"""Run against a fresh isolated CI database and the local PHP server on port 8091."""
import http.cookiejar
import json
import re
import secrets
import urllib.error
import urllib.parse
import urllib.request

BASE = 'http://localhost:8091/'
OWNER = 'owner@example.test'
password = secrets.token_urlsafe(24)


class Client:
    def __init__(self):
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def api(self, action, data=None, expected=200):
        state_url = BASE + 'api.php?action='
        request = urllib.request.Request(state_url + action)
        if data is not None:
            request.add_header('Content-Type', 'application/json')
            request.add_header('X-CSRF-Token', self.api('state')['csrf'])
            request.data = json.dumps(data).encode()
        try:
            response = self.opener.open(request)
        except urllib.error.HTTPError as error:
            response = error
        payload = json.load(response)
        assert response.status == expected, (action, response.status, payload)
        return payload


boss, guest = Client(), Client()
installer = BASE + 'pasang.php'
form = boss.opener.open(installer).read().decode()
token = re.search(r'name="csrf" value="([^"]+)"', form)[1]
fields = urllib.parse.urlencode(dict(
    csrf=token, username='Admin Tes', email=OWNER,
    password=password, confirm=password)).encode()
assert 'sudah aktif' in boss.opener.open(installer, fields).read().decode()
assert 'sudah disiapkan' in boss.opener.open(installer, fields).read().decode()
boss.api('login', dict(email=OWNER, password=password))
for action, mail in [('approve', 'yana@example.test'), ('reject', 'ariel@example.test')]:
    person = Client()
    credentials = dict(email=mail, password=password)
    person.api('register', dict(username=mail.split('@')[0], confirm=password, **credentials))
    person.api('login', credentials, 403)
    state = boss.api('state')
    assert state['owner'] and 'requests' not in person.api('state')
    pending = next(row for row in state['requests'] if row['email'] == mail)
    target = dict(id=pending['id'])
    person.api(action, target, 401)
    boss.api(action, target)
    boss.api(action, target, 409)
    person.api('login', credentials, 200 if action == 'approve' else 401)
    if action == 'approve':
        assert person.api('state')['admin'] and not person.api('state')['owner']
        person.api('approve', target, 403)
public = guest.api('state')
assert len(public['slots']) == 20 and not public['admin']
assert all('plate' not in slot for slot in public['slots'])
print('PASS: installation, approval, rejection, role boundaries, public slots.')
