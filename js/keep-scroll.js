/*
stops pages from jumping back to the top after a button or link
before the page unloads, it saves where you are
if the same page reloads then it scrolls back to that spot
a different page would start from the top
 */

(function () {
    const page = window.location.pathname; // address of current page

    // if you wre already on the page then it scrolls back to where you were
    let saved = null;
    try {
        saved = JSON.parse(sessionStorage.getItem('keepScroll'));
    } catch (e) {}
    // delete the position once it has been read so it cant be used again accidentally
    sessionStorage.removeItem('keepScroll');

    // only scroll back if something was saved on the same page
    // going between pages won't use the position from the previous page
    if (saved && saved.page === page) {
        window.scrollTo(0, saved.y); // jump to the saved spot
        // if images have changed then it makes sure everything has loaded
        // and then jumps back to be position again
        window.addEventListener('load', function() {
            window.scrollTo(0, saved.y);
        });
    }

    // page will remember the position
    window.addEventListener('pagehide', function () {
        // JSON.stringify turns object into text because session can only store text
        sessionStorage.setItem('keepScroll', JSON.stringify({
            page: page,
            y: window.scrollY // number of pixels scrolled from the top
        }));
    });

})();
