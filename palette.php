<?php
/**
 * Admin Quick Search — Command Palette UI & Keyboard Navigation
 */
$aqsJson = json_encode($quickSearchItems, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<style>
#aqs-trigger {
  position: fixed;
  right: 20px;
  bottom: 20px;
  z-index: 9998;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  background: #171717;
  color: #ffffff;
  border: 1px solid #333333;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
  transition: background 150ms, transform 150ms;
}
#aqs-trigger:hover {
  background: #b91c1c;
  border-color: #b91c1c;
  transform: translateY(-1px);
}
#aqs-trigger kbd {
  background: rgba(255, 255, 255, 0.16);
  color: #ffffff;
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 11px;
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
}

#aqs-backdrop {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(15, 23, 42, 0.55);
  backdrop-filter: blur(2px);
  align-items: flex-start;
  justify-content: center;
  padding: 8vh 16px 16px;
}
#aqs-backdrop.aqs-open {
  display: flex;
}

#aqs-modal {
  width: 100%;
  max-width: 600px;
  background: #ffffff;
  border: 1px solid #e5e5e5;
  border-top: 3px solid #b91c1c;
  border-radius: 6px;
  box-shadow: 0 24px 50px rgba(0, 0, 0, 0.28);
  overflow: hidden;
  text-align: left;
  color: #171717;
}

#aqs-input-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 16px;
  border-bottom: 1px solid #e5e5e5;
}
#aqs-input {
  flex: 1;
  border: none;
  outline: none;
  font-size: 15px;
  color: #171717;
  background: transparent;
}
#aqs-input::placeholder {
  color: #9ca3af;
}
#aqs-esc {
  font-size: 11px;
  color: #737373;
  background: #f5f5f5;
  border: 1px solid #d4d4d4;
  border-radius: 4px;
  padding: 2px 6px;
  cursor: pointer;
}

#aqs-results {
  max-height: 380px;
  overflow-y: auto;
  padding: 6px 0;
}

.aqs-section-label {
  padding: 6px 16px 4px;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #737373;
}

.aqs-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 16px;
  cursor: pointer;
  border-left: 3px solid transparent;
  transition: background 100ms;
}
.aqs-item:hover,
.aqs-item.aqs-active {
  background: #fef2f2;
  border-left-color: #b91c1c;
}
.aqs-item-main {
  min-width: 0;
}
.aqs-item-title {
  font-size: 14px;
  font-weight: 600;
  color: #171717;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.aqs-item.aqs-active .aqs-item-title {
  color: #b91c1c;
}
.aqs-item-desc {
  font-size: 12px;
  color: #737373;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.aqs-item-badge {
  flex-shrink: 0;
  font-size: 11px;
  font-weight: 600;
  color: #525252;
  background: #f5f5f5;
  border: 1px solid #e5e5e5;
  padding: 2px 8px;
  border-radius: 4px;
}

.aqs-empty {
  padding: 28px 16px;
  text-align: center;
  font-size: 13px;
  color: #737373;
}

#aqs-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 16px;
  border-top: 1px solid #e5e5e5;
  background: #fafafa;
  font-size: 11px;
  color: #737373;
}
#aqs-footer kbd {
  background: #ffffff;
  border: 1px solid #d4d4d4;
  border-radius: 3px;
  padding: 1px 5px;
  font-size: 10px;
  color: #404040;
}
</style>

<button type="button" id="aqs-trigger" title="Quick Search (Ctrl+K)">
  <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
  </svg>
  <span><?= __('Quick Search') ?></span>
  <kbd id="aqs-shortcut-hint">Ctrl K</kbd>
</button>

<div id="aqs-backdrop" role="dialog" aria-modal="true" aria-label="Admin Quick Search">
  <div id="aqs-modal">
    <div id="aqs-input-wrap">
      <svg width="16" height="16" fill="none" stroke="#737373" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
      </svg>
      <input
        type="text"
        id="aqs-input"
        autocomplete="off"
        spellcheck="false"
        placeholder="<?= htmlspecialchars(__('Jump to menu, setting, or module (e.g. Theme, Location, Backup)...')) ?>"
      >
      <button type="button" id="aqs-esc">ESC</button>
    </div>
    <div id="aqs-results"></div>
    <div id="aqs-footer">
      <span><kbd>&uarr;</kbd> <kbd>&darr;</kbd> <?= __('Navigate') ?> &middot; <kbd>Enter</kbd> <?= __('Open') ?></span>
      <span id="aqs-count"></span>
    </div>
  </div>
</div>

<script>
(function () {
  if (window.__aqsInitialized) return;
  window.__aqsInitialized = true;

  const ITEMS = <?= $aqsJson ?: '[]' ?>;
  const CURRENT_MODULE = <?= json_encode((string) ($current_module ?? '')) ?>;
  const ADMIN_BASE = <?= json_encode(AWB) ?>;
  const AQS_AUTO_TARGET = <?= json_encode((string) ($aqsAutoTarget ?? '')) ?>;
  const RECENT_KEY = 'slims_aqs_recent_v1';

  const trigger = document.getElementById('aqs-trigger');
  const backdrop = document.getElementById('aqs-backdrop');
  const input = document.getElementById('aqs-input');
  const escBtn = document.getElementById('aqs-esc');
  const resultsEl = document.getElementById('aqs-results');
  const countEl = document.getElementById('aqs-count');
  const hintEl = document.getElementById('aqs-shortcut-hint');

  if (!trigger || !backdrop || !input || !resultsEl) return;

  if (navigator.platform && /Mac/i.test(navigator.platform)) {
    hintEl.textContent = '⌘ K';
  }

  let filtered = [];
  let activeIndex = 0;

  function getRecentUrls() {
    try {
      return JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
    } catch (e) {
      return [];
    }
  }

  function saveRecent(url) {
    try {
      const list = getRecentUrls().filter(function (u) { return u !== url; });
      list.unshift(url);
      localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, 5)));
    } catch (e) {}
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function scoreItem(item, tokens) {
    const title = (item.title || '').toLowerCase();
    const mod = (item.module || '').toLowerCase();
    const grp = (item.group || '').toLowerCase();
    const desc = (item.description || '').toLowerCase();
    const kw = (item.keywords || '').toLowerCase();
    const haystack = title + ' ' + mod + ' ' + grp + ' ' + desc + ' ' + kw;

    for (let i = 0; i < tokens.length; i++) {
      if (haystack.indexOf(tokens[i]) === -1) return -1;
    }

    let score = 0;
    const full = tokens.join(' ');
    if (title === full) score += 100;
    else if (title.indexOf(full) === 0) score += 70;
    else if (title.indexOf(full) !== -1) score += 45;
    if (mod.indexOf(full) !== -1) score += 20;
    if (kw.indexOf(full) !== -1) score += 15;
    return score;
  }

  function render(query) {
    const q = (query || '').trim().toLowerCase();
    let label = '';

    if (q === '') {
      const recentUrls = getRecentUrls();
      const recentItems = recentUrls
        .map(function (u) { return ITEMS.find(function (it) { return it.url === u; }); })
        .filter(Boolean);

      if (recentItems.length > 0) {
        filtered = recentItems.concat(
          ITEMS.filter(function (it) { return recentUrls.indexOf(it.url) === -1; }).slice(0, 12)
        );
        label = '<?= __('Recent & Quick Menus') ?>';
      } else {
        filtered = ITEMS.slice(0, 15);
        label = '<?= __('Quick Menus') ?>';
      }
    } else {
      const tokens = q.split(/\s+/).filter(Boolean);
      filtered = ITEMS
        .map(function (it) { return { item: it, score: scoreItem(it, tokens) }; })
        .filter(function (x) { return x.score >= 0; })
        .sort(function (a, b) { return b.score - a.score; })
        .slice(0, 20)
        .map(function (x) { return x.item; });
      label = filtered.length ? '<?= __('Matches') ?>' : '';
    }

    activeIndex = 0;
    countEl.textContent = filtered.length + ' / ' + ITEMS.length;

    if (!filtered.length) {
      resultsEl.innerHTML = '<div class="aqs-empty"><?= __('No matching menu or setting found.') ?></div>';
      return;
    }

    let html = label ? '<div class="aqs-section-label">' + escapeHtml(label) + '</div>' : '';
    filtered.forEach(function (item, idx) {
      const activeCls = idx === activeIndex ? ' aqs-active' : '';
      const badge = item.module + (item.group && item.group !== item.module ? ' · ' + item.group : '');
      html += '<div class="aqs-item' + activeCls + '" data-idx="' + idx + '">'
        + '<div class="aqs-item-main">'
        + '<div class="aqs-item-title">' + escapeHtml(item.title) + '</div>'
        + (item.description ? '<div class="aqs-item-desc">' + escapeHtml(item.description) + '</div>' : '')
        + '</div>'
        + '<span class="aqs-item-badge">' + escapeHtml(badge) + '</span>'
        + '</div>';
    });

    resultsEl.innerHTML = html;
  }

  function updateActive(newIndex) {
    if (!filtered.length) return;
    activeIndex = (newIndex + filtered.length) % filtered.length;
    const nodes = resultsEl.querySelectorAll('.aqs-item');
    nodes.forEach(function (el, idx) {
      el.classList.toggle('aqs-active', idx === activeIndex);
      if (idx === activeIndex) {
        el.scrollIntoView({ block: 'nearest' });
      }
    });
  }

  function highlightSidebarItem(targetUrl) {
    if (!targetUrl || typeof jQuery === 'undefined') return;
    const links = jQuery('#sidepan a.subMenuItem');
    if (!links.length) return;

    let matched = null;
    links.each(function () {
      const href = jQuery(this).attr('href') || '';
      if (href === targetUrl) {
        matched = jQuery(this);
        return false;
      }
    });

    if (matched) {
      links.removeClass('curModuleLink');
      matched.addClass('curModuleLink');
      if (matched[0] && matched[0].scrollIntoView) {
        matched[0].scrollIntoView({ block: 'nearest' });
      }
    }
  }

  function navigateTo(item) {
    if (!item || !item.url) return;
    saveRecent(item.url);
    closePalette();

    if (item.newTab) {
      window.open(item.url, '_blank', 'noopener,noreferrer');
      return;
    }

    // Cross-module jump: reload admin shell with ?mod=<modPath> so navbar & sidebar switch cleanly
    if (item.ajax && item.modPath && item.modPath !== CURRENT_MODULE) {
      window.location.href = ADMIN_BASE + 'index.php?mod=' + encodeURIComponent(item.modPath) + '&aqs_target=' + encodeURIComponent(item.url);
      return;
    }

    if (item.ajax && typeof jQuery !== 'undefined' && jQuery('#mainContent').length && typeof jQuery('#mainContent').simbioAJAX === 'function') {
      highlightSidebarItem(item.url);
      jQuery('#mainContent').simbioAJAX(item.url, { method: 'get' });
    } else {
      window.location.href = item.url;
    }
  }

  // Highlight active sidebar item after cross-module Quick Search jump & clean URL
  if (AQS_AUTO_TARGET) {
    if (typeof jQuery !== 'undefined') {
      jQuery(document).ready(function () {
        highlightSidebarItem(AQS_AUTO_TARGET);
      });
    }
    if (window.history && window.history.replaceState) {
      const cleanUrl = new URL(window.location.href);
      cleanUrl.searchParams.delete('aqs_target');
      window.history.replaceState({}, document.title, cleanUrl.toString());
    }
  }

  function openPalette() {
    backdrop.classList.add('aqs-open');
    input.value = '';
    render('');
    setTimeout(function () { input.focus(); }, 10);
  }

  function closePalette() {
    backdrop.classList.remove('aqs-open');
  }

  trigger.addEventListener('click', openPalette);
  escBtn.addEventListener('click', closePalette);
  backdrop.addEventListener('click', function (e) {
    if (e.target === backdrop) closePalette();
  });

  input.addEventListener('input', function () {
    render(input.value);
  });

  resultsEl.addEventListener('click', function (e) {
    const row = e.target.closest('.aqs-item');
    if (!row) return;
    const idx = parseInt(row.dataset.idx, 10);
    if (!isNaN(idx) && filtered[idx]) {
      navigateTo(filtered[idx]);
    }
  });

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (backdrop.classList.contains('aqs-open')) {
        closePalette();
      } else {
        openPalette();
      }
      return;
    }

    if (!backdrop.classList.contains('aqs-open')) return;

    if (e.key === 'Escape') {
      e.preventDefault();
      closePalette();
    } else if (e.key === 'ArrowDown') {
      e.preventDefault();
      updateActive(activeIndex + 1);
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      updateActive(activeIndex - 1);
    } else if (e.key === 'Enter') {
      e.preventDefault();
      if (filtered[activeIndex]) {
        navigateTo(filtered[activeIndex]);
      }
    }
  });
})();
</script>
