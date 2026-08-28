const defaultInit = () => {
    //########################################################## Missing or Improper alt Text on Images start ##########################################################
    const images = document.getElementsByTagName('img');
    const newImages = Array.from(images).filter((img) => img.alt === undefined || img.alt.trim() === '');

    newImages.forEach((img, index) => {
        if (img.classList.contains('decorative')) {
            img.alt = ''; 
        } else {
            img.alt = `Descriptive text for image ${index + 1}`;
        }
    });
    //########################################################## Missing or Improper alt Text on Images end ##########################################################

    //########################################################## Add aria-label or title for Interactive Elements Without Labels start ##########################################################
    const buttons = document.querySelectorAll('button, [role="button"]');
    buttons.forEach((btn, index) => {
        if (!btn.textContent.trim() && !btn.getAttribute('aria-label')) {
            btn.setAttribute('aria-label', `Button ${index + 1}`);
        }
    });

    const links = document.querySelectorAll('a');
    links.forEach((link, index) => {
        if (!link.textContent.trim() && !link.getAttribute('aria-label')) {
            link.setAttribute('aria-label', `Link ${index + 1}`);
        }
    });
    //########################################################## Add aria-label or title for Interactive Elements Without Labels end ##########################################################

    //########################################################## Background Images Accessibility Enhancements start ##########################################################
    const backgrounds = document.querySelectorAll('div[style*="background-image"]');
    backgrounds.forEach((div, index) => {
        if (!div.getAttribute('role')) {
            div.setAttribute('role', 'img');
            div.setAttribute('aria-label', `Background image ${index + 1}`);
            div.setAttribute('aria-hidden', 'true');
        }
    });
    //########################################################## Background Images Accessibility Enhancements end ##########################################################

    //########################################################## Anchor Tags Improvements start ##########################################################
    const anchorTags = document.querySelectorAll('a');
    anchorTags.forEach((anchor, index) => {
        if (!anchor.hasAttribute('target')) {
            anchor.setAttribute('target', '_self');
        }

        if (!anchor.getAttribute('aria-label') && !anchor.textContent.trim()) {
            const img = anchor.querySelector('img');

            if (img && img.getAttribute('alt')) {
                anchor.setAttribute('aria-label', img.getAttribute('alt'));
            } else {
                anchor.setAttribute('aria-label', `Link ${index + 1}`);
            }
        }
    });
    //########################################################## Anchor Tags Improvements end ##########################################################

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

    //########################################################## Onclick Elements Accessibility start ##########################################################
    const onclickEls = document.querySelectorAll('[onclick]');
    onclickEls.forEach((el) => {
        if (el.nodeName === 'DIV' && !el.getAttribute('role')) {
            el.setAttribute('role', 'button');
        }
    });
    //########################################################## Onclick Elements Accessibility end ##########################################################

    //########################################################## Input Fields Accessibility start ##########################################################
    const inputs = document.querySelectorAll('input');
    inputs.forEach((input, index) => {
        if (!input.getAttribute('aria-label') && !input.getAttribute('placeholder')) {
            input.setAttribute('aria-label', `Input field ${index + 1}`);
        }
    });
    //########################################################## Input Fields Accessibility end ##########################################################

    //########################################################## Heading Structure Adjustments start ##########################################################
    const headings = document.querySelectorAll('h1, h2, h3, h4, h5, h6');
    let lastLevel = 1;
    headings.forEach((heading) => {
        const currentLevel = parseInt(heading.tagName.substring(1), 10);
        if (currentLevel > lastLevel + 1) {
            const newLevel = lastLevel + 1;
            const newHeading = document.createElement(`h${newLevel}`);
            newHeading.innerHTML = heading.innerHTML;

            Array.from(heading.attributes).forEach((attr) => {
                newHeading.setAttribute(attr.name, attr.value);
            });

            heading.replaceWith(newHeading);
        }
        lastLevel = currentLevel;
    });
    //########################################################## Heading Structure Adjustments end ##########################################################

    //########################################################## Language Attribute on HTML Tag start ##########################################################
    const htmlTag = document.documentElement;
    if (!htmlTag.hasAttribute('lang')) {
        htmlTag.setAttribute('lang', 'en');
    }
    //########################################################## Language Attribute on HTML Tag end ##########################################################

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
