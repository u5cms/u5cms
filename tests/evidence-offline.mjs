import assert from 'node:assert/strict';
import {mkdirSync, readFileSync, writeFileSync} from 'node:fs';
import {join} from 'node:path';
import {createKeys, unlock, decryptRow} from '../evidence/crypto.mjs';

const [, , directory, action] = process.argv;
const passphrase = 'offline installation test fixture';
if (action === 'initialise') {
    const keys = await createKeys(passphrase);
    const target = join(directory, 'state', 'keys');
    mkdirSync(target, {mode: 0o700});
    writeFileSync(join(target, 'keys.json'), JSON.stringify(keys), {mode: 0o600});
    // Exercise recovery from an interrupted setup: public.pem is derived from the committed bundle.
} else {
    assert.equal(action, 'recover');
    const keys = JSON.parse(readFileSync(join(directory, 'offline-keys.json')));
    const row = JSON.parse(readFileSync(join(directory, 'offline-record.json')));
    const recovered = await decryptRow(row, await unlock(keys, passphrase), keys.kid);
    assert.deepEqual(Buffer.from(recovered.sender_evidence_json), readFileSync(join(directory, 'expected-envelope')));
    assert.equal(Buffer.from(recovered.datacsv).toString(), 'Second example');
}
