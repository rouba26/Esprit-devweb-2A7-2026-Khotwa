document.addEventListener("DOMContentLoaded", function () {

    const form = document.getElementById("appointmentForm");

    if (!form) {
        return;
    }

    form.addEventListener("submit", function (event) {

        const date = document.getElementById("date_rdv").value;
        const heure = document.getElementById("heure").value;
        const mode = document.getElementById("mode").value;
        const motif = document.getElementById("motif").value.trim();

        const dateError = document.getElementById("dateError");
        const heureError = document.getElementById("heureError");
        const modeError = document.getElementById("modeError");
        const motifError = document.getElementById("motifError");

        dateError.textContent = "";
        heureError.textContent = "";
        modeError.textContent = "";
        motifError.textContent = "";

        let valid = true;

        if (date === "") {
            dateError.textContent = "Veuillez choisir une date.";
            valid = false;
        }

        if (heure === "") {
            heureError.textContent = "Veuillez choisir une heure.";
            valid = false;
        }

        if (date !== "" && heure !== "") {

            const rendezVous = new Date(date + "T" + heure);

            if (rendezVous <= new Date()) {
                dateError.textContent =
                    "Le rendez-vous doit être dans le futur.";
                valid = false;
            }
        }

        if (!["presentiel", "en_ligne"].includes(mode)) {
            modeError.textContent =
                "Veuillez choisir un mode de consultation.";
            valid = false;
        }

        if (Array.from(motif).length > 500) {
            motifError.textContent =
                "Le motif ne doit pas dépasser 500 caractères.";
            valid = false;
        }

        if (!valid) {
            event.preventDefault();
        }

    });

});document.addEventListener("DOMContentLoaded", function () {

    document.querySelectorAll(".appointment-edit-form")
        .forEach(function (form) {

            form.addEventListener("submit", function (event) {

                const date = form.elements["date_rdv"].value;
                const heure = form.elements["heure"].value;
                const mode = form.elements["mode"].value;
                const motif = form.elements["motif"].value.trim();
                const error = form.querySelector(".form-error");

                error.textContent = "";

                if (!date || !heure) {

                    error.textContent =
                        "Veuillez choisir une date et une heure.";

                } else if (
                    new Date(date + "T" + heure) <= new Date()
                ) {

                    error.textContent =
                        "Le rendez-vous doit être dans le futur.";

                } else if (
                    !/^(?:[01]\d|2[0-3]):(?:00|30)$/.test(heure)
                ) {

                    error.textContent =
                        "Veuillez choisir un créneau de 30 minutes.";

                } else if (
                    !["presentiel", "en_ligne"].includes(mode)
                ) {

                    error.textContent =
                        "Mode de consultation invalide.";

                } else if (Array.from(motif).length > 500) {

                    error.textContent =
                        "Le motif ne doit pas dépasser 500 caractères.";

                }

                if (error.textContent !== "") {
                    event.preventDefault();
                }

            });

        });

    document.querySelectorAll(".medical-confirm-form")
        .forEach(function (form) {

            form.addEventListener("submit", function (event) {

                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }

            });

        });

    document.querySelectorAll(".feedback-form")
        .forEach(function (form) {

            form.addEventListener("submit", function (event) {

                const note = form.elements["note"].value;

                const commentaire =
                    form.elements["commentaire"].value.trim();

                const error = form.querySelector(".form-error");

                error.textContent = "";

                if (!["1", "2", "3", "4", "5"].includes(note)) {

                    error.textContent =
                        "Veuillez choisir une note entre 1 et 5.";

                } else if (Array.from(commentaire).length > 1000) {

                    error.textContent =
                        "Le commentaire ne doit pas dépasser 1000 caractères.";

                }

                if (error.textContent !== "") {
                    event.preventDefault();
                }

            });

        });

});
document.addEventListener('DOMContentLoaded', () => {
 document.querySelectorAll('.moderation-reject').forEach(form => {
 form.addEventListener('submit', event => {
 const length = form.elements.reason.value.trim().length;
 if (length < 5 || length > 500) { event.preventDefault(); form.querySelector('.form-error').textContent = 'Motif : 5 à 500 caractères.'; }
 });
 });
});

document.addEventListener('DOMContentLoaded', () => {
 const date = document.getElementById('agenda-date');
 if (!date) return;
 const filter = () => document.querySelectorAll('[data-agenda-day]').forEach(day => { day.hidden = !!date.value && day.dataset.agendaDay !== date.value; });
 date.addEventListener('change', filter);
 document.getElementById('agenda-reset').addEventListener('click', () => { date.value = ''; filter(); });
});
