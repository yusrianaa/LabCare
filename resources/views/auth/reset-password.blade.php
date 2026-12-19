<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password - LabCare</title>
</head>
<body>
<main style="max-width:420px;margin:64px auto;font-family:Arial,sans-serif;">
    <h1>Reset Password</h1>
    <form id="reset-password-form">
        <input type="hidden" id="token" value="{{ $token }}">
        <label style="display:grid;gap:6px;margin-bottom:14px;">
            Email
            <input id="email" type="email" value="{{ request('email') }}" required>
        </label>
        <label style="display:grid;gap:6px;margin-bottom:14px;">
            Password baru
            <input id="password" type="password" minlength="8" required>
        </label>
        <label style="display:grid;gap:6px;margin-bottom:14px;">
            Konfirmasi password baru
            <input id="password_confirmation" type="password" minlength="8" required>
        </label>
        <p id="reset-message" role="status"></p>
        <button type="submit">Reset password</button>
    </form>
</main>
<script>
document.querySelector('#reset-password-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = document.querySelector('#reset-message');
    const password = document.querySelector('#password').value;
    const confirmation = document.querySelector('#password_confirmation').value;

    if (password !== confirmation) {
        message.textContent = 'Konfirmasi password tidak sama.';
        return;
    }

    const response = await fetch('/api/reset-password', {
        method: 'POST',
        headers: {'Accept': 'application/json', 'Content-Type': 'application/json'},
        body: JSON.stringify({
            token: document.querySelector('#token').value,
            email: document.querySelector('#email').value,
            password,
            password_confirmation: confirmation,
        }),
    });
    const result = await response.json();
    message.textContent = result.message || 'Reset password gagal.';
    if (response.ok) window.setTimeout(() => window.location.assign('/'), 1200);
});
</script>
</body>
</html>
