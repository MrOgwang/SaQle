const toast = {

     //Show a toast notification.
     show(message, type = 'success', duration = 5000) {

         const container = document.getElementById('toast-container');

         if (!container) {
             throw new Error('#toast-container was not found.');
         }

         const element = document.createElement('div');

         element.className = `toast ${type}`;

         const messageElement = document.createElement('span');

         /*
         * Use textContent rather than innerHTML.
         *
         * This prevents a toast message from becoming
         * an XSS injection point.
         */
         messageElement.textContent = message;

         const closeButton = document.createElement('button');

         closeButton.type = 'button';
         closeButton.className = 'close-btn';
         closeButton.setAttribute('aria-label', 'Close notification');

         closeButton.textContent = '×';

         closeButton.addEventListener('click', () => element.remove());

         element.append(messageElement, closeButton);

         container.appendChild(element);

         container.showPopover();

         if(duration > 0){
             setTimeout(() => {
                 element.remove();
                 container.hidePopover();
             }, duration);
         }

         return element;
     },

     //Success notification.
     success(message, duration = 5000) {
         return this.show(message, 'success', duration);
     },

     //Error notification.
     error(message, duration = 5000) {
         return this.show(message, 'error', duration);
     },

     //Warning notification.
     warning(message, duration = 5000) {
         return this.show(message, 'warning', duration);
     },

     //Information notification.
     info(message, duration = 5000) {
         return this.show(message, 'info', duration);
     }
};