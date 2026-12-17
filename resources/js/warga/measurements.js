function decimalText(value) {
    const text = String(value);
    return text.includes('.') ? text.replace(/0+$/, '').replace(/\.$/, '') : text;
}

export function renderMeasurements(root, records, bmi = null) {
    const value = key => records[key]?.value == null ? '—' : decimalText(records[key].value);
    root.querySelectorAll('[data-measurement]').forEach(node => {
        const code = node.dataset.measurement;
        node.textContent = code === 'BP'
            ? [value('SBP'), value('DBP')].join(' / ')
            : code === 'BMI' ? (bmi === null ? '—' : decimalText(bmi)) : value(code);
    });
}
