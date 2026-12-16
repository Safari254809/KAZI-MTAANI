// Kazi Mtaani: client-side validation and interactive features

// Skills shown for each trade (this is the "extra interactive feature").
// Keep these in sync with the list in submit.php.
const SKILLS = {
    "Mason":         ["Bricklaying", "Plastering", "Tiling", "Foundation work", "Paving"],
    "Plumber":       ["Pipe fitting", "Leak repair", "Drainage", "Water tank installation", "Bathroom fittings"],
    "Electrician":   ["House wiring", "Fault finding", "Solar installation", "Security lights", "Meter connection"],
    "Mechanic":      ["Engine repair", "Brakes and suspension", "Car diagnostics", "Motorbike repair", "Servicing"],
    "Mama Fua":      ["Hand washing", "Ironing", "House cleaning", "Carpet cleaning", "Cooking"],
    "Errand Runner": ["Shopping", "Bill payments", "Parcel delivery", "Queueing for services", "Market runs"],
    "Boda Boda":     ["Passenger rides", "Parcel delivery", "Night rides", "Airport and bus stage runs", "Own helmet provided"]
};

const form      = document.getElementById("fundiForm");
const service   = document.getElementById("service_type");
const skillsBox = document.getElementById("skillsBox");
const bio       = document.getElementById("bio");
const counter   = document.getElementById("bioCounter");

// ---- Feature 1: skills list changes with the chosen trade ----
service.addEventListener("change", function () {
    const list = SKILLS[service.value];
    skillsBox.innerHTML = "";
    setError("skills", "");

    if (!list) {
        skillsBox.innerHTML = '<p class="hint">Choose your trade above to see the skills that go with it.</p>';
        return;
    }

    list.forEach(function (skill) {
        const label = document.createElement("label");
        const box = document.createElement("input");
        box.type = "checkbox";
        box.name = "skills[]";
        box.value = skill;
        label.appendChild(box);
        label.appendChild(document.createTextNode(" " + skill));
        skillsBox.appendChild(label);
    });
});

// ---- Feature 2: live character counter for the bio ----
bio.addEventListener("input", function () {
    const length = bio.value.length;
    counter.textContent = length + " / 400";
    counter.classList.toggle("near-limit", length >= 360);
});

// ---- Validation helpers ----
function setError(name, message) {
    const span = document.querySelector('.error[data-for="' + name + '"]');
    span.textContent = message;
    span.closest(".field").classList.toggle("invalid", message !== "");
    return message === "";   // true when the field is valid
}

function validate() {
    let ok = true;
    const v = function (name) { return form.elements[name].value.trim(); };

    // Full name: letters, spaces, apostrophes and hyphens, at least two words
    const name = v("full_name");
    if (name === "") {
        ok = setError("full_name", "Enter your full name.") && ok;
    } else if (!/^[A-Za-z' -]{2,}\s+[A-Za-z' -]{2,}$/.test(name)) {
        ok = setError("full_name", "Enter at least two names, using letters only.") && ok;
    } else { setError("full_name", ""); }

    // Phone: Kenyan format, 07XXXXXXXX or 01XXXXXXXX
    const phone = v("phone");
    if (phone === "") {
        ok = setError("phone", "Enter your phone number.") && ok;
    } else if (!/^(07|01)\d{8}$/.test(phone)) {
        ok = setError("phone", "Use 10 digits starting with 07 or 01, for example 0712345678.") && ok;
    } else { setError("phone", ""); }

    // Location
    if (v("location").length < 3) {
        ok = setError("location", "Enter the estate or town where you work.") && ok;
    } else { setError("location", ""); }

    // Service type
    if (v("service_type") === "") {
        ok = setError("service_type", "Choose what you do.") && ok;
    } else { setError("service_type", ""); }

    // Skills: at least one ticked
    if (form.querySelectorAll('input[name="skills[]"]:checked').length === 0) {
        ok = setError("skills", "Tick at least one skill. Choose your trade first if the list is empty.") && ok;
    } else { setError("skills", ""); }

    // Experience
    const exp = v("experience_years");
    if (exp === "" || isNaN(exp) || Number(exp) < 0 || Number(exp) > 60 || !Number.isInteger(Number(exp))) {
        ok = setError("experience_years", "Enter your years of experience as a whole number from 0 to 60.") && ok;
    } else { setError("experience_years", ""); }

    // Availability
    if (!form.querySelector('input[name="availability"]:checked')) {
        ok = setError("availability", "Choose when you are available.") && ok;
    } else { setError("availability", ""); }

    // Daily rate (optional, but if given it must make sense)
    const rate = v("daily_rate");
    if (rate !== "" && (isNaN(rate) || Number(rate) < 0 || Number(rate) > 100000)) {
        ok = setError("daily_rate", "Enter a rate between 0 and 100,000, or leave it empty.") && ok;
    } else { setError("daily_rate", ""); }

    // Bio
    const bioText = v("bio");
    if (bioText.length < 20 || bioText.length > 400) {
        ok = setError("bio", "Your bio must be between 20 and 400 characters.") && ok;
    } else {
        setError("bio", "");
    }

    return ok;
}

// Check everything before the form is sent
form.addEventListener("submit", function (event) {
    if (!validate()) {
        event.preventDefault();
        const firstBad = form.querySelector(".field.invalid");
        if (firstBad) { firstBad.scrollIntoView({ behavior: "smooth", block: "center" }); }
    }
});

// Clear a field's error as soon as the person starts fixing it
form.addEventListener("input", function (event) {
    const name = event.target.name.replace("[]", "");
    const span = document.querySelector('.error[data-for="' + name + '"]');
    if (span && span.textContent !== "") { setError(name, ""); }
});
