// Маска «+7 (___) ___-__-__» для всех полей телефона на сайте (чекаут,
// регистрация, профиль, модалка обратного звонка, форма B2B и т. п.) —
// без привязки к конкретной форме, просто по type="tel".
function formatPhone(digits) {
  digits = digits.slice(0, 11);
  if (!digits) return '';

  let result = '+7';
  const rest = digits.slice(1);

  if (rest.length > 0) result += ` (${rest.slice(0, 3)}`;
  if (rest.length >= 3) result += ')';
  if (rest.length > 3) result += ` ${rest.slice(3, 6)}`;
  if (rest.length > 6) result += `-${rest.slice(6, 8)}`;
  if (rest.length > 8) result += `-${rest.slice(8, 10)}`;

  return result;
}

function digitsFromValue(value) {
  let digits = value.replace(/\D/g, '');

  if (digits.startsWith('8') && digits.length === 11) {
    digits = `7${digits.slice(1)}`;
  } else if (!digits.startsWith('7') && digits) {
    digits = `7${digits}`;
  }

  return digits.slice(0, 11);
}

function applyMask(input) {
  input.value = formatPhone(digitsFromValue(input.value));
}

document.addEventListener(
  'focus',
  (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'tel') return;
    if (!input.value) input.value = '+7 ';
  },
  true,
);

document.addEventListener('input', (event) => {
  const input = event.target;
  if (!(input instanceof HTMLInputElement) || input.type !== 'tel') return;
  applyMask(input);
});

document.addEventListener(
  'blur',
  (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'tel') return;
    if (digitsFromValue(input.value).length <= 1) input.value = '';
  },
  true,
);

document.querySelectorAll('input[type="tel"]').forEach((input) => {
  if (input.value) applyMask(input);
});
