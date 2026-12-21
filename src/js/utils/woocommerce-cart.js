export function getWooCommerceCartButton(productId) {
  const id = String(productId ?? '');

  if (!/^[1-9]\d*$/.test(id)) return null;

  return {
    className: ' ajax_add_to_cart add_to_cart_button',
    productId: id,
  };
}
