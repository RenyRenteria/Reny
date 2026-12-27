import assert from 'node:assert/strict';
import test from 'node:test';

import { postFilter } from '../../resources/js/features/admin-community-posts.js';

test('post search matches Spanish titles regardless of accents, case or surrounding spaces', () => {
    const matches = postFilter('  PANAMA  ', '');
    assert.equal(matches('Gracias, Panamá', 'published'), true);
    assert.equal(matches('Ensayo en Panama', 'draft'), true);
    assert.equal(matches('De vuelta al estudio', 'draft'), false);
});

test('status and title filters must both match, and clearing the filters restores all posts', () => {
    const matches = postFilter('Ensayo', 'scheduled');
    assert.equal(matches('Ensayo general', 'scheduled'), true);
    assert.equal(matches('Ensayo general', 'published'), false);
    assert.equal(matches('Gira', 'scheduled'), false);
    assert.equal(postFilter('', 'draft')('Gira', 'draft'), true);
    assert.equal(postFilter('', '')('Gira', 'archived'), true);
});
