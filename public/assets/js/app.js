(() => {
    "use strict";

    document.addEventListener("submit", (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const submitter = event.submitter;
        const message = submitter instanceof HTMLElement
            ? submitter.getAttribute("data-confirm")
            : null;

        if (message && !window.confirm(message)) {
            event.preventDefault();
            return;
        }

        const submitButtons = form.querySelectorAll('button[type="submit"]');
        submitButtons.forEach((button) => {
            button.disabled = true;
            button.classList.add("is-loading");
        });
    });
})();
