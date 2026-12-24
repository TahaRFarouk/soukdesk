// New order form: add product rows and show the total while typing.
// The server calculates the real total again, so this is only a preview.
const form = document.getElementById('order-form');
const rows = document.getElementById('rows');
const total = document.getElementById('total');

function updateTotal() {
  let sum = 0;
  for (const row of rows.children) {
    const option = row.querySelector('select').selectedOptions[0];
    const quantity = Number(row.querySelector('input').value) || 0;
    sum += Number(option.dataset.price || 0) * quantity;
  }
  total.textContent = String(sum).replace(/\B(?=(\d{3})+$)/g, ' ');
}

document.getElementById('add-row').addEventListener('click', () => {
  const row = rows.firstElementChild.cloneNode(true);
  row.querySelector('select').value = '';
  row.querySelector('input').value = 1;
  rows.append(row);
  row.querySelector('select').focus();
});

form.addEventListener('input', updateTotal);
updateTotal();
