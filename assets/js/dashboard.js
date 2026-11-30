document.querySelectorAll(".activity-day[data-bar-height]").forEach((day) => {
    const height = Number(day.dataset.barHeight);
    if (Number.isFinite(height) && height >= 0 && height <= 100) {
        day.style.setProperty("--bar-height", `${height}%`);
    }
});

document.querySelectorAll(".progress-fill[data-progress-width]").forEach((fill) => {
    const width = Number(fill.dataset.progressWidth);
    if (Number.isFinite(width) && width >= 0 && width <= 100) {
        fill.style.width = `${width}%`;
    }
});
