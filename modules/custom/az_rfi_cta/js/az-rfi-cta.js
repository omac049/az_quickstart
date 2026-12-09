/**
 * @file
 * Switches RFI calls to action to Apply once the visitor has sent the RFI.
 *
 * Pages are cached for everyone, so the server never decides which version
 * to show. Both versions are in the page; this script picks one using a flag
 * kept in the visitor's browser (localStorage).
 */
((Drupal, drupalSettings, once) => {
  const KEY = 'azRfiCompleted';

  function hasCompleted() {
    try {
      return window.localStorage.getItem(KEY) !== null;
    } catch (e) {
      return false;
    }
  }

  function setCompleted(value) {
    try {
      if (value) {
        window.localStorage.setItem(KEY, String(Date.now()));
      } else {
        window.localStorage.removeItem(KEY);
      }
    } catch (e) {
      // Storage blocked: keep showing the RFI version.
    }
  }

  Drupal.behaviors.azRfiCta = {
    attach(context) {
      // Testing aid: add ?rfi-reset to any URL to go back to the RFI version.
      if (new URLSearchParams(window.location.search).has('rfi-reset')) {
        setCompleted(false);
      }
      if (drupalSettings.azRfiCta && drupalSettings.azRfiCta.completed) {
        setCompleted(true);
      }
      const completed = hasCompleted();
      once('az-rfi-cta', '[data-az-rfi-cta]', context).forEach((cta) => {
        cta.querySelector('[data-az-rfi-state="rfi"]').hidden = completed;
        cta.querySelector('[data-az-rfi-state="apply"]').hidden = !completed;
        cta.dataset.azRfiCta = completed ? 'apply' : 'rfi';
      });
    },
  };
})(Drupal, drupalSettings, once);
