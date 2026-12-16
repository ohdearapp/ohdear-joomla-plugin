<?php

/**
 * @copyright   (C) 2026 Oh Dear
 * @license     GNU General Public License version 2 or later; see LICENSE
 */
defined('_JEXEC') or exit;

/**
 * Confirmation dialog for destructive actions, in place of the browser's confirm().
 *
 * A submit button opts in with data attributes; clicking it opens this dialog, and confirming submits the button's form:
 *   data-ohdear-confirm="Disable the Mixed content check?"   the title
 *   data-ohdear-confirm-text="It stops running…"            the explanation
 *   data-ohdear-confirm-button="Disable check"              the label of the confirm button
 */
?>
<dialog id="ohdear-confirm-dialog" class="ohdear-confirm" aria-labelledby="ohdear-confirm-title" aria-describedby="ohdear-confirm-text">
    <form method="dialog" class="ohdear-confirm__body">
        <div class="ohdear-confirm__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            </svg>
        </div>
        <div class="ohdear-confirm__content">
            <h2 class="ohdear-confirm__title" id="ohdear-confirm-title"></h2>
            <p class="ohdear-confirm__text" id="ohdear-confirm-text"></p>
        </div>
        <div class="ohdear-confirm__actions">
            <button type="submit" value="cancel" class="ohdear-button-secondary" autofocus>Cancel</button>
            <button type="submit" value="confirm" class="ohdear-button-danger" id="ohdear-confirm-button">Confirm</button>
        </div>
    </form>
</dialog>
