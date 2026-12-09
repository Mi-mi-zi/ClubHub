/*
 makes the Club Gallery arrows slide the pictures sideways like a carousel,
 instead of reloading the whole page.
 If JavaScript is off, the arrows still work as normal links (the old way).
 */
(function () {

    // find the photo grid, stop if this page has no gallery
    let current = document.querySelector('.club-gallery-mosaic');
    if (!current) {
        return;
    }

    // every picture path
    let photos = [];
    try {
        photos = JSON.parse(current.dataset.photos || '[]');
    } catch (e) {
        return; // bad data: leave the normal links working
    }

    // with 0 or 1 pictures there is nothing to slide
    if (photos.length < 2) {
        return;
    }

    // which picture is shown first right now
    let start = parseInt(current.dataset.start, 10) || 0;

    // how many boxes the grid has (5, or fewer if the club has fewer pictures)
    const slotCount = current.querySelectorAll('.club-gallery-photo').length;

    // how long the slide takes in ms (0 for people who turned off animations)
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const slideTime = reduceMotion ? 0 : 800;

    // space in px between the old and new pictures while they slide
    const gap = 16;

    // stops a double click starting a second slide halfway through the first
    let sliding = false;

    // put the grid inside a "window" that hides anything outside its edges,
    // so the pictures can slide in and out of view
    const viewport = document.createElement('div');
    viewport.className = 'club-gallery-viewport';
    current.parentNode.insertBefore(viewport, current);
    viewport.appendChild(current);

    // the transform for a grid sitting just off to the right (1) or left (-1)
    function offSide(side) {
        if (side === 1) {
            return 'translateX(calc(100% + ' + gap + 'px))';
        }
        return 'translateX(calc(-100% - ' + gap + 'px))';
    }

    // waits for a number of milliseconds
    function wait(ms) {
        return new Promise(function (resolve) {
            setTimeout(resolve, ms);
        });
    }

    // loads a picture in the background so it is ready before it slides in
    function preload(src) {
        return new Promise(function (resolve) {
            const img = new Image();
            img.onload = resolve;
            img.onerror = resolve; // a broken picture should not freeze the gallery
            img.src = src;
        });
    }

    // the picture paths to show when the gallery starts at "first"
    // (% wraps back round to the beginning, the same as the PHP does)
    function picturesFrom(first) {
        const list = [];
        for (let i = 0; i < slotCount; i++) {
            list.push(photos[(first + i) % photos.length]);
        }
        return list;
    }

    // puts pictures into a grid's boxes
    function fill(grid, list, first) {
        grid.querySelectorAll('.club-gallery-photo').forEach(function (slot, i) {
            slot.querySelector('img').src = list[i];

            if (slot.classList.contains('club-gallery-see-all')) {
                // the "See all" box keeps its link, just with the new position in it
                const url = new URL(slot.href);
                url.searchParams.set('gallery_start', first);
                slot.href = url;
            } else {
                // the other boxes open the picture itself in a new tab
                slot.href = list[i];
            }
        });
    }

    // updates the address bar and the "See all photos" link,
    // so refreshing the page shows the same pictures
    function rememberStart() {
        const url = new URL(window.location.href);
        url.searchParams.set('gallery_start', start);
        history.replaceState(null, '', url); // changes the address without reloading

        document.querySelectorAll('.club-gallery-all-link').forEach(function (link) {
            const linkUrl = new URL(link.href);
            linkUrl.searchParams.set('gallery_start', start);
            link.href = linkUrl;
        });
    }

    // slides the gallery: direction 1 = next, -1 = previous
    function move(direction) {
        if (sliding) {
            return;
        }
        sliding = true;

        // work out the new first picture and which pictures go with it
        const newStart = (start + direction + photos.length) % photos.length;
        const newPictures = picturesFrom(newStart);

        // wait until the new pictures have loaded, so they don't pop in halfway
        Promise.all(newPictures.map(preload)).then(function () {

            // 1. make a copy of the grid holding the new pictures
            const next = current.cloneNode(true);
            fill(next, newPictures, newStart);
            next.classList.add('club-gallery-incoming');

            // 2. park it just off screen on the side it comes in from
            //    (next = comes in from the right, previous = from the left)
            next.style.transform = offSide(direction);
            viewport.appendChild(next);
            void next.offsetWidth; // makes the browser place it there before animating

            // 3. slide both grids at the same time:
            //    the old one leaves on the other side, the new one moves into the middle
            const slide = 'transform ' + slideTime + 'ms ease-in-out';
            current.style.transition = slide;
            next.style.transition = slide;
            current.style.transform = offSide(-direction);
            next.style.transform = 'translateX(0)';

            return wait(slideTime).then(function () {

                // 4. the slide has finished: throw away the old grid
                viewport.removeChild(current);

                // the new grid becomes the normal one again
                next.classList.remove('club-gallery-incoming');
                next.style.transition = '';
                next.style.transform = '';
                current = next;

                start = newStart;
                rememberStart();
            });

        }).then(function () {
            sliding = false; // ready for the next click
        });
    }

    // take over the arrow links
    document.querySelectorAll('.club-gallery-arrow').forEach(function (arrow) {
        arrow.addEventListener('click', function (event) {
            event.preventDefault(); // stops the link reloading the page
            move(parseInt(arrow.dataset.move, 10));
        });
    });

})();