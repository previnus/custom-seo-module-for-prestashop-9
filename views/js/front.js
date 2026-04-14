document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-seo-toggle]').forEach(function (toggleButton) {
    toggleButton.addEventListener('click', function () {
      var container = toggleButton.closest('.seo-section');
      var moreText = container ? container.querySelector('[data-seo-moretext]') : null;

      if (!moreText) {
        return;
      }

      var isExpanded = moreText.classList.contains('is-visible');
      var nextLabel = isExpanded ? toggleButton.getAttribute('data-read-more') : toggleButton.getAttribute('data-read-less');
      var nextSymbol = isExpanded ? toggleButton.getAttribute('data-read-more-symbol') : toggleButton.getAttribute('data-read-less-symbol');

      moreText.classList.toggle('is-visible', !isExpanded);
      toggleButton.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
      toggleButton.textContent = nextLabel + ' ' + nextSymbol;
    });
  });
});
