// Global helpers
window.SMAPTS = {
  kpiColor: function (value) {
    if (value == null || isNaN(value)) return '#6c757d';
    if (value < 50) return '#dc3545';
    if (value < 75) return '#ffc107';
    return '#28a745';
  }
};
