export async function loginToPro(page, username, password) {
    const usernameTextbox = page.getByLabel('Username or Email Address');
    const passwordTextbox = page.getByLabel('Password', { exact: true });
    const loginButton = page.getByRole('button', { name: 'Log In' });

    await usernameTextbox.fill(username);
    await passwordTextbox.fill(password);
    await loginButton.click();

}
