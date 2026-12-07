// SPDX-License-Identifier: GPL-3.0-or-later
const form = document.getElementById('signin');
const status = document.getElementById('status');
const submit = document.getElementById('submit');
const username = document.getElementById('username');
const password = document.getElementById('password');
const credentials = document.getElementById('credentials');

// The inputs have no form names. Only the WebOS account client receives credentials.
form.addEventListener('submit', event => event.preventDefault());
async function openSignIn() {
    const {createAccountsClient, UserFiles} = await import('/assets/desktop/account-services.mjs');
    const client = createAccountsClient({persistSession: true});
    let account = await client.restore();
    function showAccount() {
        credentials.hidden = Boolean(account);
        username.disabled = password.disabled = Boolean(account);
        submit.textContent = account ? 'Continue as ' + account.displayName : 'Sign in with WebOS';
    }
    showAccount();
    status.textContent = '';
    form.hidden = false;
    submit.disabled = false;
    form.addEventListener('submit', async () => {
        if (submit.disabled) return;
        submit.disabled = true;
        status.textContent = 'Opening Classes…';
        try {
            if (!account) {
                account = await client.authenticate({mode: 'signin', username: username.value, password: password.value});
                password.value = '';
                showAccount();
            }
            const files = new UserFiles(client.createFileAuthority());
            const {ticket} = await files.request('launch', {resource: 'moodle', username: account.displayName});
            if (!/^[\w-]{43}$/.test(ticket)) throw Error('Classroom launch unavailable.');
            const launch = document.createElement('form');
            launch.method = 'post';
            launch.action = './launch.php';
            for (const [name, value] of Object.entries({ticket, directlogin: '1'})) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                launch.append(input);
            }
            document.body.append(launch);
            launch.submit();
        } catch (error) {
            password.value = '';
            status.textContent = account ? 'Classes could not open. Try again or open the WebOS desktop.' :
                'Sign-in failed. Check your WebOS username and password and try again.';
            submit.disabled = false;
        }
    });
}
window.addEventListener('pageshow', event => { if (event.persisted) window.location.reload(); });
openSignIn().catch(() => { status.textContent = 'WebOS sign-in is unavailable. Reload this page to try again.'; });
