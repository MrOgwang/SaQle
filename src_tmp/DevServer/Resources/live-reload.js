(() => {
     'use strict';

     const endpoint = '/__saqle/live-reload';
     const pollInterval = 1000;

     let currentVersion = null;
     let checking = false;

     async function checkForUpdates() {

         if (checking || document.visibilityState === 'hidden') {
             return;
         }

         checking = true;

         try {
             const response = await fetch(endpoint, {
                 method: 'GET',
                 cache: 'no-store',
                 headers: {
                     'Accept': 'application/json'
                 }
             });

             if (!response.ok) {
                 return;
             }

             const data = await response.json();

             if (typeof data.version !== 'number') {
                 return;
             }

             if (currentVersion === null) {
                 currentVersion = data.version;
                 return;
             }

             if (data.version !== currentVersion) {
                 window.location.reload();
             }

         } catch (error) {
             // The development server may temporarily be unavailable.
             // Try again on the next polling cycle.
         } finally {
             checking = false;
         }
     }

     checkForUpdates();

     window.setInterval(checkForUpdates, pollInterval);

})();
