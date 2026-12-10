/**
 * @file
 * Switches RFI calls to action to Apply once the visitor has sent an RFI.
 *
 * Pages are cached for everyone, so the server never decides which version
 * to show. Both versions are in the page; this script picks one using a flag
 * kept in the visitor's browser (localStorage).
 *
 * Any form can report a completed RFI, either by dispatching an event:
 *   document.dispatchEvent(new CustomEvent('az-rfi-completed'));
 * or by calling Drupal.azRfiCta.markCompleted().
 */
((Drupal, drupalSettings, once) => {
  const KEY = 'azRfiCompleted';
  const EVENT = 'az-rfi-completed';
  const DAY_MS = 24 * 60 * 60 * 1000;

  /**
   * Gets how many days the flag is kept. Zero means no limit.
   *
   * @return {number}
   *   The number of days.
   */
  function expireDays() {
    const settings = drupalSettings.azRfiCta || {};
    const days = parseInt(settings.expireDays, 10);
    return Number.isFinite(days) && days > 0 ? days : 0;
  }

  /**
   * Stores or clears the flag.
   *
   * @param {boolean} value
   *   True to store the flag, false to clear it.
   */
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

  /**
   * Checks whether the visitor has sent an RFI that has not expired.
   *
   * @return {boolean}
   *   True if the Apply version should show.
   */
  function hasCompleted() {
    let stored = null;
    try {
      stored = window.localStorage.getItem(KEY);
    } catch (e) {
      return false;
    }
    if (stored === null) {
      return false;
    }
    const days = expireDays();
    const storedAt = parseInt(stored, 10);
    // A value that is not a time cannot be checked against the limit, so it
    // counts as expired.
    if (
      days &&
      (!Number.isFinite(storedAt) || Date.now() - storedAt > days * DAY_MS)
    ) {
      setCompleted(false);
      return false;
    }
    return true;
  }

  /**
   * Shows the right version of every call to action in the page.
   */
  function refresh() {
    const completed = hasCompleted();
    document.querySelectorAll('[data-az-rfi-cta]').forEach((cta) => {
      const rfi = cta.querySelector('[data-az-rfi-state="rfi"]');
      const apply = cta.querySelector('[data-az-rfi-state="apply"]');
      if (!rfi || !apply) {
        return;
      }
      rfi.hidden = completed;
      apply.hidden = !completed;
      cta.dataset.azRfiCta = completed ? 'apply' : 'rfi';
    });
  }

  Drupal.azRfiCta = {
    hasCompleted,
    markCompleted() {
      setCompleted(true);
      refresh();
    },
    reset() {
      setCompleted(false);
      refresh();
    },
  };

  once('az-rfi-cta-listener', 'html').forEach(() => {
    document.addEventListener(EVENT, () => Drupal.azRfiCta.markCompleted());
  });

  Drupal.behaviors.azRfiCta = {
    attach() {
      // Store the flag once per page load. Behaviors attach again whenever
      // content is added to the page, and storing it each time would undo
      // Drupal.azRfiCta.reset() on the confirmation page.
      if (drupalSettings.azRfiCta && drupalSettings.azRfiCta.completed) {
        once('az-rfi-cta-completed', 'html').forEach(() => {
          setCompleted(true);
        });
      }
      refresh();
    },
  };
})(Drupal, drupalSettings, once);
