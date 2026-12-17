export function initializeClock(clock) {
    if (!clock) return;

    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23',
    });

    function updateClock() {
        const time = formatter.format(new Date());
        clock.textContent = time;
        clock.dateTime = time;
    }

    updateClock();
    window.setInterval(updateClock, 1000);
}
