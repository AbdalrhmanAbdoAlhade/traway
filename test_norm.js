function normalize(uri) {
  let u = uri.replace(/\{\{base_url\}\}\//, '');
  u = u.replace(/\{\{[^}]+\}\}/g, '{param}');
  u = u.replace(/\{[^}]+\}/g, '{param}');
  u = u.replace(/\/(\d+)(\/|$)/g, '/{param}$1');
  return u.replace(/\/+/, '/');
}
console.log('1:', normalize('{{base_url}}/api/v1/admin/partners/999999'));
console.log('2:', normalize('api/v1/admin/partners/{organization}'));
console.log('3:', normalize('{{base_url}}/api/v1/admin/coupons/{{coupon}}'));
console.log('4:', normalize('{{base_url}}/api/v1/admin/coupons'));
console.log('5:', normalize('{{base_url}}/api/v1/auth/login'));
