document.querySelectorAll(".modal-overlay").forEach(function (overlay) {
    overlay.addEventListener("mousedown", function (event) {
        if (event.target === overlay) {
            overlay.classList.remove("open");
        }
    });
});
