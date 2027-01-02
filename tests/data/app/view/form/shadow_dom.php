<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Shadow DOM</title>
</head>
<body>
<p id="light-text">Light DOM text</p>
<!-- Same text as the link in the shadow root: searches must not leak out of the shadow root -->
<a href="/form/file" class="light-link">Shadow Link</a>

<shadow-widget id="widget">
    <span slot="slotted">Slotted text</span>
</shadow-widget>

<closed-widget id="closed-widget"></closed-widget>

<late-widget id="late-widget"></late-widget>

<script>
    customElements.define('shadow-widget', class extends HTMLElement {
        constructor() {
            super();
            this.attachShadow({mode: 'open'}).innerHTML = `
                <div id="shadow-wrapper">
                    <p class="greeting">Hello from the shadow DOM</p>
                    <a href="/info" id="shadow-link">Shadow Link</a>
                    <button type="button" id="shadow-button">Shadow Button</button>
                    <label for="shadow-input">Shadow Field</label>
                    <input id="shadow-input" name="shadow_field">
                    <!-- Slots have names, too: fields must not be confused with them -->
                    <slot name="title"></slot>
                    <input id="shadow-title" name="title">
                    <!-- The name contains a tab and quotes, which must be escaped in CSS -->
                    <input id="shadow-escaped" name="tab&#9;&quot;quoted&quot;">
                    <input type="checkbox" id="shadow-checkbox" name="shadow_checkbox" value="agree">
                    <label for="shadow-checkbox">Shadow Checkbox</label>
                    <!-- The value is also a tag name: the checkbox must win over a CSS match -->
                    <input type="checkbox" id="shadow-tag-checkbox" name="shadow_tag_checkbox" value="button">
                    <input type="radio" id="shadow-radio-yes" name="shadow_radio" value="yes">
                    <input type="radio" id="shadow-radio-no" name="shadow_radio" value="no">
                    <div id="result"></div>
                    <slot name="slotted"></slot>
                    <nested-widget></nested-widget>
                </div>
            `;
            const result = this.shadowRoot.getElementById('result');
            this.shadowRoot.getElementById('shadow-button').addEventListener('click', () => {
                result.textContent = 'Shadow Button clicked';
            });
        }
    });

    customElements.define('nested-widget', class extends HTMLElement {
        constructor() {
            super();
            this.attachShadow({mode: 'open'}).innerHTML = '<span class="nested">Nested shadow text</span>';
        }
    });

    // Like a lazily loaded component: the element is on the page before it has a shadow root
    setTimeout(() => customElements.define('late-widget', class extends HTMLElement {
        constructor() {
            super();
            this.attachShadow({mode: 'open'}).innerHTML = '<span>Late shadow text</span>';
        }
    }), 1000);

    customElements.define('closed-widget', class extends HTMLElement {
        constructor() {
            super();
            this.attachShadow({mode: 'closed'}).innerHTML = '<span>Closed shadow text</span>';
        }
    });
</script>
</body>
</html>
