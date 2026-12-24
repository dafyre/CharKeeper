'use strict';

// Choosing a healing spell or item sets the effect to healing, and the target to someone on the same side.
// Choosing something else after that goes back to an opponent.
document.addEventListener('change', (event) => {
  const choice = event.target;
  if (!choice.matches('select[name="what"], select[name="spell"]')) return;
  const { effect, target } = choice.form.elements;
  const heals = choice.selectedOptions[0].dataset.heals !== undefined;
  const healedBefore = effect.value === 'heal';
  if (!heals && !healedBefore) return;
  effect.value = heals ? 'heal' : 'half';
  if (!target) return; // an encounter has only the two of them
  const { self, foe } = target.dataset;
  const ownSide = [...target.options].find((option) => option.value === self).parentElement;
  const onOwnSide = target.selectedOptions[0].parentElement === ownSide;
  if (heals && !onOwnSide) target.value = self;
  if (!heals && onOwnSide && foe) target.value = foe;
});
