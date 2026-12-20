const form = document.querySelector("#login-form");
const message = document.querySelector("#message");

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  message.textContent = "";

  const response = await fetch("/api/login", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      username: form.username.value,
      password: form.password.value,
    }),
  });

  const data = await response.json();
  if (!response.ok || !data.success) {
    message.textContent = data.error || "Login failed.";
    return;
  }

  message.style.color = "#067647";
  message.textContent = `Signed in as ${data.account.name} (${data.role}).`;
});
