/**
 * Submits the "results per page" form when another value is selected.
 *
 * Replaces the former inline onchange handler, which a Content Security Policy
 * without 'unsafe-inline' blocks. The listener is delegated to the document, so
 * it also works after the result list was replaced (e.g. by the Ajaxify example).
 */
document.addEventListener('change', (event) => {
  const select = event.target;
  if (!(select instanceof HTMLSelectElement) || !select.hasAttribute('data-solr-results-per-page')) {
    return;
  }
  if (select.form) {
    select.form.requestSubmit ? select.form.requestSubmit() : select.form.submit();
  }
});
