/* Rate Star listing actions. Native provider voting owns all state changes. */
(function () {
  'use strict';
  var busy = new Set();
  document.addEventListener('click', async function (event) {
    var button = event.target.closest('button[data-vwrsr-vote]');
    var group = button && button.closest('.vwrsr-listing');
    if (!group) return;
    event.preventDefault();
    var id = group.dataset.vwrsrPost;
    if (busy.has(id)) return;
    busy.add(id);
    var siblings = Array.from(document.querySelectorAll('.vwrsr-listing')).filter(function (node) { return node.dataset.vwrsrPost === id; });
    siblings.forEach(function (node) { node.querySelectorAll('button').forEach(function (item) { item.disabled = true; }); });
    try {
      var body = new URLSearchParams({action: 'vwrsr_listing_vote', post_id: id, vote: button.dataset.vwrsrVote, _wpnonce: button.dataset.nonce});
      var response = await fetch(group.dataset.endpoint, {method: 'POST', credentials: 'same-origin', body: body});
      if (!response.ok) throw new Error('unavailable');
      await response.text();
      for (var node of siblings) {
        if (!node.isConnected) continue;
        var url = new URL(node.dataset.endpoint, window.location.href);
        url.search = new URLSearchParams({action: 'vwrsr_listing_summary', post_id: id, stars: node.dataset.stars, likes: node.dataset.likes}).toString();
        var refreshed = await fetch(url, {credentials: 'same-origin', cache: 'no-store'});
        if (!refreshed.ok) throw new Error('unavailable');
        var data = await refreshed.json();
        if (!data.success || typeof data.data.html !== 'string') throw new Error('unavailable');
        var parsed = new DOMParser().parseFromString(data.data.html, 'text/html');
        var summary = parsed.querySelector('.vwrsr-listing');
        if (summary) node.replaceWith(document.importNode(summary, true));
      }
    } catch (_) {
      siblings.forEach(function (node) { var status = node.querySelector('.vwrsr-listing-status'); if (status) status.textContent = node.dataset.error; });
    } finally {
      busy.delete(id);
      siblings.forEach(function (node) { node.querySelectorAll('button').forEach(function (item) { item.disabled = false; }); });
    }
  });
}());
