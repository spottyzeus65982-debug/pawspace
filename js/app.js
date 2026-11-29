/* PAW SPACE front-end behaviour: banner slider, stylist slider, cart panel, pet stepper. */
document.addEventListener('DOMContentLoaded', function () {
  // Landing banner: dots + auto play
  var banner = document.querySelector('[data-banner]');
  if (banner) {
    var slides = banner.querySelectorAll('[data-banner-slide]');
    var current = 0, timer = null;
    var show = function (i) {
      current = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.classList.toggle('active', n === current); });
    };
    var play = function () {
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
      clearInterval(timer);
      timer = setInterval(function () { show(current + 1); }, 7000);
    };
    banner.addEventListener('click', function (e) {
      var dot = e.target.closest('[data-banner-dot]');
      if (dot) { show(parseInt(dot.getAttribute('data-banner-dot'), 10)); play(); }
    });
    banner.addEventListener('mouseenter', function () { clearInterval(timer); });
    banner.addEventListener('mouseleave', play);
    play();
  }

  // Stylist sliders (3 per page, 1 on mobile)
  document.querySelectorAll('[data-stylist-carousel]').forEach(function (box) {
    var count = box.querySelectorAll('.sc-card').length;
    var prev = box.querySelector('.sc-prev'), next = box.querySelector('.sc-next');
    var page = 0;
    var perPage = function () { return parseInt(getComputedStyle(box).getPropertyValue('--per'), 10) || 3; };
    var update = function () {
      var pages = Math.ceil(count / perPage());
      page = Math.max(0, Math.min(page, pages - 1));
      box.style.setProperty('--page', page);
      prev.hidden = page === 0;
      next.hidden = page >= pages - 1;
    };
    prev.addEventListener('click', function () { page--; update(); });
    next.addEventListener('click', function () { page++; update(); });
    window.addEventListener('resize', update);
    update();
  });

  // Cart panel: type filter, quantity, delete (quantity and delete are saved in the database)
  var cart = document.getElementById('cart');
  var cartSend = function (data) {
    if (!cart || !cart.getAttribute('data-endpoint')) { return Promise.resolve(null); }
    var body = new FormData();
    body.append('csrf', cart.getAttribute('data-csrf'));
    Object.keys(data).forEach(function (key) { body.append(key, data[key]); });
    return fetch(cart.getAttribute('data-endpoint'), { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .catch(function () { return null; });
  };
  if (cart) {
    var items = function () { return Array.prototype.slice.call(cart.querySelectorAll('.cart-item')); };
    var refresh = function () {
      var all = items();
      cart.querySelector('[data-cart-count]').textContent = all.length;
      cart.querySelector('.cart-empty').hidden = all.length > 0;
    };
    cart.addEventListener('click', function (e) {
      var tab = e.target.closest('[data-cart-filter]');
      if (tab) {
        var type = tab.getAttribute('data-cart-filter');
        cart.querySelectorAll('[data-cart-filter]').forEach(function (t) {
          var on = t === tab;
          t.classList.toggle('active', on);
          t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        items().forEach(function (it) { it.hidden = type !== 'all' && it.getAttribute('data-pet') !== type; });
        return;
      }
      var qty = e.target.closest('[data-cart-qty]');
      if (qty) {
        var value = qty.parentNode.querySelector('[data-cart-qty-value]');
        value.textContent = Math.max(1, parseInt(value.textContent, 10) + parseInt(qty.getAttribute('data-cart-qty'), 10));
        cartSend({ action: 'qty', cart: qty.closest('.cart-item').getAttribute('data-cart-id'), quantity: value.textContent });
        return;
      }
      if (e.target.closest('[data-cart-remove]')) {
        var line = e.target.closest('.cart-item');
        cartSend({ action: 'remove', cart: line.getAttribute('data-cart-id') });
        line.remove();
        refresh();
      }
    });
  }

  // Homepage "Add to Cart": saves the product in the cart, then reloads with the "Added To Cart" popup
  document.querySelectorAll('[data-add-to-cart]').forEach(function (button) {
    button.addEventListener('click', function () {
      var product = button.getAttribute('data-add-to-cart');
      if (product === '0') { location.hash = 'added'; return; }   // sample product without a database id
      cartSend({ action: 'add', product: product }).then(function (data) {
        if (data && data.ok) { location.hash = 'added'; location.reload(); } else { alert('Could not add the product. Please try again.'); }
      });
    });
  });

  // Number of pets stepper
  document.querySelectorAll('.stepper').forEach(function (box) {
    var input = box.querySelector('input');
    box.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-step]');
      if (!btn) { return; }
      var min = parseInt(input.min, 10) || 1, max = parseInt(input.max, 10) || 9;
      input.value = Math.max(min, Math.min(max, (parseInt(input.value, 10) || min) + parseInt(btn.getAttribute('data-step'), 10)));
    });
  });
});
