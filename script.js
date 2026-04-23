document.getElementById("contactForm").addEventListener("submit", async function(e){

    e.preventDefault(); // stop default submit

    let valid = true;

    let form = this;
    let button = form.querySelector("button");
    let status = document.getElementById("formStatus");

    let setStatus = (message, type) => {
        if (!status) {
            if (message) alert(message);
            return;
        }
        status.textContent = message || "";
        status.className = "form-status" + (type ? " " + type : "");
    };

    let name = document.getElementById("name").value.trim();
    let email = document.getElementById("email").value.trim();
    let subject = document.getElementById("subject").value.trim();
    let message = document.getElementById("message").value.trim();

    // Clear errors
    document.getElementById("nameError").innerText="";
    document.getElementById("emailError").innerText="";
    document.getElementById("subjectError").innerText="";
    document.getElementById("messageError").innerText="";
    setStatus("", "");

    // Validation
    if(name.length < 2){
        document.getElementById("nameError").innerText="Enter valid name";
        valid=false;
    }

    let emailPattern=/^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if(!emailPattern.test(email)){
        document.getElementById("emailError").innerText="Invalid email";
        valid=false;
    }

    if(subject.length < 3){
        document.getElementById("subjectError").innerText="Too short";
        valid=false;
    }

    if(message.length < 10){
        document.getElementById("messageError").innerText="Minimum 10 characters";
        valid=false;
    }

    if(!valid) return;

    // Recaptcha check if enabled
    if (document.querySelector(".g-recaptcha")) {
        if (typeof grecaptcha === "undefined" || !grecaptcha.getResponse()) {
            setStatus("Please complete the captcha.", "error");
            return;
        }
    }

    // Disable button + show loading
    button.disabled = true;
    button.innerText = "Sending...";

    try {
        let formData = new FormData(form);

        let response = await fetch("send.php", {
            method: "POST",
            body: formData
        });

        let result = await response.text();

        if (!response.ok) {
            setStatus(result || "Something went wrong. Try again.", "error");
        } else {
            setStatus(result, "success");
            form.reset();
            if (typeof grecaptcha !== "undefined") {
                grecaptcha.reset();
            }
        }

    } catch (error) {
        setStatus("Something went wrong. Try again.", "error");
    } finally {
        // Always restore the button state after the request finishes.
        button.disabled = false;
        button.innerText = "Send Message";
    }

});
