// Shows browser alerts to the customer. customer_header.php adds this file to every customer page.

async function checkAlerts(pageIsNew) {
    const response = await fetch('customer_alerts.php');
    if (!response.ok || response.redirected) { return; } // logged out, or something went wrong

    for (const alertData of await response.json()) {
        const isQuestion = alertData.type === 'question';

        // Do not interrupt a customer who is answering a question on the page right now.
        if (isQuestion && document.querySelector('.question')) { continue; }

        // Remember what was already shown, so the same alert does not come back every 30 seconds.
        // localStorage is kept for good. sessionStorage is forgotten when the tab is closed,
        // so a question that was not answered is asked again the next time.
        const storage = isQuestion ? sessionStorage : localStorage;
        const key = alertData.type + alertData.orderId;
        if (storage.getItem(key)) { continue; }
        storage.setItem(key, 'shown');

        if (isQuestion) {
            if (confirm(alertData.text)) {
                location.href = 'customer_order.php?id=' + alertData.orderId;
                return;
            }
        } else {
            alert(alertData.text);
            // If My Orders or the tracking page was already open, it still shows the old status, so load it again.
            if (!pageIsNew && location.pathname.includes('customer_order')) { location.reload(); return; }
        }
    }
}

checkAlerts(true);
setInterval(() => checkAlerts(false), 30000);
