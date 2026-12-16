// SPDX-License-Identifier: GPL-2.0-or-later
// Executar em uma cópia confiável do tema. O teste usa a função real do player.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const read = (name) => readFileSync(new URL(name, import.meta.url), 'utf8');
const cases = JSON.parse(read('./pt-BR.json'));
const source = read('../inc/cds-ouvir-noticia.php');
const match = source.match(/function speakText\(s\) \{[\s\S]*?\n  \}/);
assert.ok(match, 'A função speakText mudou. Revise a extração do teste.');
assert.ok(cases.length > 0, 'Não há casos de teste.');

const outputs = runInNewContext(match[0] + '\ninputs.map(speakText)', {
    inputs: cases.map(([input]) => input)
}, { timeout: 1000, contextCodeGeneration: { strings: false, wasm: false } });

cases.forEach(([input, expected], index) => {
    assert.equal(outputs[index], expected, input);
});
console.log('JavaScript | ' + cases.length + ' de ' + cases.length + ' casos passaram.');
