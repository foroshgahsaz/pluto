(() => {
  const MONTHS = [
    '', 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند',
  ];
  const WEEKDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

  function latinDigits(value) {
    return String(value).replace(/[۰-۹٠-٩]/g, (d) => {
      const map = {
        '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4',
        '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
        '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4',
        '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
      };
      return map[d] ?? d;
    });
  }

  function persianDigits(value) {
    return String(value).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
  }

  function gregorianToJalali(gy, gm, gd) {
    const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    const gy2 = gm > 2 ? gy + 1 : gy;
    let days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4)
      - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400)
      + gd + g_d_m[gm - 1];
    let jy = -1595 + (33 * Math.floor(days / 12053));
    days %= 12053;
    jy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      jy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    let jm;
    let jd;
    if (days < 186) {
      jm = 1 + Math.floor(days / 31);
      jd = 1 + (days % 31);
    } else {
      jm = 7 + Math.floor((days - 186) / 30);
      jd = 1 + ((days - 186) % 30);
    }
    return [jy, jm, jd];
  }

  function jalaliToGregorian(jy, jm, jd) {
    jy += 1595;
    let days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8)
      + Math.floor(((jy % 33) + 3) / 4) + jd
      + (jm < 7 ? ((jm - 1) * 31) : (((jm - 7) * 30) + 186));
    let gy = 400 * Math.floor(days / 146097);
    days %= 146097;
    if (days > 36524) {
      gy += 100 * Math.floor(--days / 36524);
      days %= 36524;
      if (days >= 365) days++;
    }
    gy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      gy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    let gd = days + 1;
    const sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    let gm = 1;
    for (; gm <= 12 && gd > sal_a[gm]; gm++) {
      gd -= sal_a[gm];
    }
    return [gy, gm, gd];
  }

  function isLeapJalali(jy) {
    const breaks = [1, 5, 9, 13, 17, 22, 26, 30];
    const cycle = jy - 979;
    const cycleYear = cycle % 33;
    return breaks.includes(((cycleYear % 33) + 33) % 33) || cycleYear === 1;
  }

  function daysInJalaliMonth(jy, jm) {
    if (jm <= 6) return 31;
    if (jm <= 11) return 30;
    return isLeapJalali(jy) ? 30 : 29;
  }

  function parseValue(value, withTime) {
    const raw = latinDigits(String(value || '').trim());
    if (!raw) return null;
    const match = raw.match(/^(\d{3,4})[\/\-](\d{1,2})[\/\-](\d{1,2})(?:\s+(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?)?$/);
    if (!match) return null;
    return {
      jy: Number(match[1]),
      jm: Number(match[2]),
      jd: Number(match[3]),
      hour: withTime ? Number(match[4] || 0) : 0,
      minute: withTime ? Number(match[5] || 0) : 0,
    };
  }

  function formatValue(parts, withTime) {
    const date = `${parts.jy}/${String(parts.jm).padStart(2, '0')}/${String(parts.jd).padStart(2, '0')}`;
    if (!withTime) return date;
    return `${date} ${String(parts.hour).padStart(2, '0')}:${String(parts.minute).padStart(2, '0')}`;
  }

  function weekdayIndex(jy, jm, jd) {
    const [gy, gm, gd] = jalaliToGregorian(jy, jm, jd);
    // JS: 0=Sun ... convert to Saturday-first index
    const js = new Date(gy, gm - 1, gd).getDay();
    return (js + 1) % 7;
  }

  document.addEventListener('alpine:init', () => {
    Alpine.data('plutoJalaliPicker', (withTime = true) => ({
      open: false,
      withTime: !!withTime,
      viewJy: 1404,
      viewJm: 1,
      selectedJd: null,
      hour: 0,
      minute: 0,
      months: MONTHS,
      weekdays: WEEKDAYS,

      init() {
        this.syncFromInput();
        this.$watch('$el.querySelector("input")?.value', () => this.syncFromInput());
      },

      inputEl() {
        return this.$refs.input || this.$el.querySelector('input.fi-input, input');
      },

      syncFromInput() {
        const parsed = parseValue(this.inputEl()?.value || '', this.withTime);
        const now = new Date();
        const [njy, njm, njd] = gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
        if (parsed) {
          this.viewJy = parsed.jy;
          this.viewJm = parsed.jm;
          this.selectedJd = parsed.jd;
          this.hour = parsed.hour;
          this.minute = parsed.minute;
        } else {
          this.viewJy = njy;
          this.viewJm = njm;
          this.selectedJd = null;
          this.hour = now.getHours();
          this.minute = now.getMinutes();
        }
      },

      toggle() {
        this.open = !this.open;
        if (this.open) this.syncFromInput();
      },

      close() {
        this.open = false;
      },

      prevMonth() {
        if (this.viewJm === 1) {
          this.viewJm = 12;
          this.viewJy -= 1;
        } else {
          this.viewJm -= 1;
        }
      },

      nextMonth() {
        if (this.viewJm === 12) {
          this.viewJm = 1;
          this.viewJy += 1;
        } else {
          this.viewJm += 1;
        }
      },

      cells() {
        const dim = daysInJalaliMonth(this.viewJy, this.viewJm);
        const start = weekdayIndex(this.viewJy, this.viewJm, 1);
        const items = [];
        for (let i = 0; i < start; i++) items.push(null);
        for (let d = 1; d <= dim; d++) items.push(d);
        return items;
      },

      pick(day) {
        if (!day) return;
        this.selectedJd = day;
        const value = formatValue({
          jy: this.viewJy,
          jm: this.viewJm,
          jd: day,
          hour: this.hour,
          minute: this.minute,
        }, this.withTime);
        const input = this.inputEl();
        if (!input) return;
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        if (!this.withTime) this.close();
      },

      applyTime() {
        if (!this.selectedJd) return;
        this.pick(this.selectedJd);
        this.close();
      },

      clear() {
        const input = this.inputEl();
        if (!input) return;
        input.value = '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        this.selectedJd = null;
        this.close();
      },

      label(day) {
        return day ? persianDigits(day) : '';
      },

      headerLabel() {
        return `${MONTHS[this.viewJm]} ${persianDigits(this.viewJy)}`;
      },
    }));
  });
})();
