document.documentElement.classList.add("register-animation-pending");

setTimeout(function () {
    document.body.classList.add("ready");
    document.documentElement.classList.remove("register-animation-pending");
    document.querySelector(".register-layout").removeAttribute("inert");
}, 5000);

var registerErrorModal = document.getElementById("registerErrorModal");
if (registerErrorModal) {
    bootstrap.Modal.getOrCreateInstance(registerErrorModal).show();
}