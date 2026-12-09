document.addEventListener("DOMContentLoaded", function(){
    //gets main account setup pop up elements
    const popup = document.getElementById("accountPopup");

    //stops the code if pop up isnt on page
    if (!popup) {
        return;
    }
    // Gets the main container and both sections of the account setup.
// This allows us to show one section at a time.
    const container = popup.querySelector(".popup-container");
    const accountStep = document.getElementById("accountStep");
    const interestStep = document.getElementById("interestStep");

    // Gets the buttons used throughout the account setup.
// Each button will have a different action depending on
// whether the user wants to continue, go back, skip or finish.
    const nextButton = document.getElementById("popupNext");
    const backButton = document.getElementById("popupBack");
    const skipButton = document.getElementById("popupSkip");
    const finishButton = document.getElementById("popupFinish");

// Gets the name and department fields so we can check
// that the user has filled in the required information
// before moving to the next step.
    const name = document.getElementById("popupName");
    const department = document.getElementById("popupDepartment");

// Gets the search bar and clear button so users can easily
// find interests or remove all their current selections.
    const search = document.getElementById("interestSearch");
    const clearButton = document.getElementById("clearInterests");

    // Gets the area where selected interests and the total
// number of selections will be displayed.
    const interestCount = document.getElementById("interestCount");
    const selectedInterests = document.getElementById("selectedInterests");

    // Gets both progress indicators so we can highlight
// which step the user is currently on.
    const progressSteps = popup.querySelectorAll(".popup-progress-step");

    // Gets all the interest checkboxes to keep track of
// which interests the user has selected.
    const checkboxes = popup.querySelectorAll(".popup-interest-tag input");

    // Gets the interest categories so they can be filtered
// when the user searches for a particular interest.
    const groups = popup.querySelectorAll(".popup-interest-group");

    //stops homepage
    // Prevents the homepage from scrolling while the pop up is open
    // Scrolling is enabled again once the pop up is closed.
    document.body.style.overflow = "hidden";

    //move to interets page
    //as long as account details have been filled in
    nextButton.addEventListener("click", function() {

        // Checks if the name field is empty.
// trim() removes extra spaces so the user cannot continue
// by entering only spaces instead of their name.
        if (name.value.trim() === "") {

// Displays a message asking the user to enter their name
// and stops them from moving to the next step.
            name.setCustomValidity("Please enter your full name");
            name.reportValidity();
            return;
        }

        // Clears the previous error message once a valid name is entered.
        name.setCustomValidity("");

        //checks department selcted
        // Checks whether the user has selected a department.
// If no department is selected, the user stays on the first step.
        if (!department.reportValidity()) {
            return;
        }
        // Hides the account details section and displays the
// interest selection section without refreshing the page.
        accountStep.hidden = true;
        interestStep.hidden = false;

        //makes interests section wider
        container.classList.add("popup-wide");

        //updates progress indicator
        progressSteps[0].classList.remove("popup-active");
        progressSteps[1].classList.add("popup-active");

        // Returns to the top of the pop up so the user can see
// the welcome message when entering the second step.
        container.scrollTop = 0;
    });

    // Clears the name validation error when the user starts typing again.
// This allows them to correct their mistake without keeping
// the previous error message active.
    name.addEventListener("input", function () {
        name.setCustomValidity("");
    });

    // Goes back to the account setup page if they want to make changes
    backButton.addEventListener("click", function () {

        // Hides the interests page and shows the account setup again.
        interestStep.hidden = true;
        accountStep.hidden = false;

// Returns the pop up to its original smaller size.
        container.classList.remove("popup-wide");

        // Highlights step one again in the progress indicator.
        progressSteps[1].classList.remove("popup-active");
        progressSteps[0].classList.add("popup-active");

        // Returns to the top of the account setup section.
        container.scrollTop = 0;

    });
    // updates selcted interests
    //keeps counter up to date without needing to reload page
    function updateInterests(){

        // Starts the counter from zero each time the function runs
// so the selected interests are counted correctly.
        let count = 0;

        // Clears the previously displayed tags before displaying
// the updated selections to prevent duplicate tags.
        selectedInterests.innerHTML = "";

        // Loops through every interest checkbox and checks
// whether it has been selected by the user.
        checkboxes.forEach(function (checkbox){

            // If the interest is selected, increases the counter
// and creates a tag to display in the selected interests area.
            if (checkbox.checked) {
                count++;

                // Creates a btn for each selected interest
                const tag = document.createElement("button");

                // Prevents the button from submitting the account setup form.
                tag.type = "button";

                // Adds the CSS class so the tag matches the ClubHub theme.
                tag.className = "popup-selected-tag";

                // Displays the selected interest name followed by a cross.
                tag.textContent = checkbox.value + " ×";

//Remove the interest when the tag is clicked
                tag.addEventListener("click", function () {
                    checkbox.checked = false;
                    updateInterests();
                });
                // Adds the newly created tag to the selected interests section.
                selectedInterests.appendChild(tag);
            }
        });

        // Displays the total number of interests currently selected.
// This number changes whenever an interest is added or removed.
        interestCount.textContent = count + " selected";

// Shows a message when no interests are selected
        if (count === 0) {
            const message = document.createElement("p");
            message.textContent =
                "Selected as many interest as you like below.";
            selectedInterests.appendChild(message);
        }
    }

// Checks that if interest is selected or removed and updates counter automaticlly
    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener("change", updateInterests);

    });


// Clears all selected interests at once rather inidivually
    clearButton.addEventListener("click", function () {

        // Loops through the checkboxes and unticks every interest.
        checkboxes.forEach(function (checkbox) {
            checkbox.checked = false;

        });
//resets counter and refresh page
        updateInterests();

    });

// Searches through the interest categories and tags and updates
    search.addEventListener("input" , function (){

        // Converts the search text to lowercase and removes extra spaces.
        const searchValue = search.value.toLowerCase().trim();

        // Keeps track of whether any matching interests have been found.
        let found = false;

// Goes through each category and checks its heading
// and individual interest tags against the search text.
        groups.forEach(function (group) {

            // Gets the category name and converts it to lowercase
// so it can be compared fairly with the search text.
            const category = group.querySelector("h3")
                .textContent.toLowerCase();

            // Gets all the interest tags within the current category.
            const tags = group.querySelectorAll(".popup-interest-tag");

// Keeps track of whether the current category contains a match.
            let groupFound = false;

            // Checks each interest to see whether its name or category
// matches what the user has typed into the search bar.
            tags.forEach(function (tag) {
                const interest = tag.textContent.toLowerCase();

                // Checks if the category or interest matches
                if (interest.includes(searchValue) ||
                    category.includes(searchValue)) {

                    // Hides interests that do not match the search.
                    tag.hidden = false;
                    groupFound = true;
                    found = true;

                } else {

                    tag.hidden = true;

                }
            });

            //Hides categories with no matchings interests
            // This prevents empty category headings from being displayed.
            group.hidden = !groupFound;
        });
// Displays a message if no matching interests are found.
        document.getElementById("noInterestsFound").hidden = found;
    });

// Allows the user to complete their account setup
// without choosing any interests
    skipButton.addEventListener("click", function () {

        // Removes any interests selected before clicking Skip
        checkboxes.forEach(function (checkbox) {
            checkbox.checked = false;
        });

        // Sends the account details to the PHP controller
        document.getElementById("popupForm").requestSubmit();

    });

// Submits the user's account details and selected interests
// so they can be saved to their account in the database
    finishButton.addEventListener("click", function () {

        document.getElementById("popupForm").requestSubmit();

    });
//update interests when page loads
    updateInterests();

});