/**
 * Page changes the widget makes on load.
 *
 * 1.0.1: the widget no longer invents
 * accessible names or roles for the host page. Removed:
 *  - placeholder alt text ("Descriptive text for image N")
 *  - placeholder names ("Button N", "Link N", "Input field N"), which could also
 *    overwrite a correct name (e.g. a link named by its image alt, or an input
 *    with a visible <label>)
 *  - role/aria-label/aria-hidden on background-image containers, which hid real
 *    content (headings, links) from screen readers (axe aria-hidden-focus,
 *    page-has-heading-one)
 *  - target="_self" on every link, role="button" on clickable divs, and
 *    heading re-tagging (cosmetic, changed page styling)
 *
 * Rule: this function must never add, change or remove an accessible name,
 * role or aria-hidden on host-page content (browser test: webmax-app repo,
 * wordpress-plugin/widget-tests/).
 */
const defaultInit = () => {
    //########################################################## Button Tags Improvements start ##########################################################
    const buttonTags = document.querySelectorAll('button');
    buttonTags.forEach((button) => {
        const isInsideForm = button.closest('form');  // Check if the button is inside a form
        const hasType = button.hasAttribute('type');  // Check if type is already set
        if (!hasType && !isInsideForm) {
            button.setAttribute('type', 'button');
        }
    });
    //########################################################## Button Tags Improvements end ##########################################################

    // Language (P1-3): the widget no longer forces lang="en" on <html>. Guessing the
    // language is wrong for non-English sites and hides a real WCAG 3.1.1 issue from
    // the site owner. The page language is only read (see pageLanguage()) for the
    // widget's own text-to-speech.

    //########################################################## Add Skip-to-Content Link start ##########################################################
    // if (!document.querySelector('a.skip-to-content')) {
    //     const skipLink = document.createElement('a');
    //     skipLink.href = '#main-content';
    //     skipLink.textContent = 'Skip to content';
    //     skipLink.className = 'skip-to-content';
    //     skipLink.style.position = 'absolute';
    //     skipLink.style.top = '0';
    //     skipLink.style.left = '-9999px';
    //     skipLink.style.zIndex = '1000';

    //     skipLink.addEventListener('focus', () => {
    //         skipLink.style.left = '0';
    //     });

    //     skipLink.addEventListener('blur', () => {
    //         skipLink.style.left = '-9999px';
    //     });

    //     document.body.prepend(skipLink);
    // }
    //########################################################## Add Skip-to-Content Link end ##########################################################
}

export default defaultInit;
