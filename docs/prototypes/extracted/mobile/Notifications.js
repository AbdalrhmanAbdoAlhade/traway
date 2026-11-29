
class Component extends DCLogic {
  constructor(props) { super(props); this.state = { tab: 0, read: false };  }
  renderVals() {
    const s = this.state;
    const all = [
      { g: 'اليوم', c: 1, k: 'flight', title: 'تذكير برحلتك لدبي', body: 'رحلتك MS 912 بعد 14 يوم. اعمل Check-in أونلاين قبلها بـ 24 ساعة.', time: 'من 10 دقايق', href: 'BookingDetails.dc.html', unread: true },
      { g: 'اليوم', c: 1, k: 'visa', title: 'مستندات ناقصة لتأشيرة السعودية', body: 'فاضل حجز الفندق وكشف الحساب البنكي عشان ملفك يكمل.', time: 'من ساعتين', href: 'VisaUpload.dc.html', unread: true, warn: true },
      { g: 'أمس', c: 1, k: 'esim', title: 'شريحة eSIM الإمارات جاهزة', body: 'تقدر تثبّتها دلوقتي وتتفعل أول ما توصل.', time: 'أمس 6:40 م', href: 'EsimActivated.dc.html', unread: true },
      { g: 'أمس', c: 3, k: 'pay', title: 'تم الدفع بنجاح', body: 'استلمنا 25,940 ج.م لحجز TRW7K2. الإيصال على بريدك.', time: 'أمس 2:15 م', href: 'PaymentHistory.dc.html', unread: false },
      { g: 'الأسبوع ده', c: 2, k: 'offer', title: 'خصم 20% على المالديف', body: 'عرض شهر العسل ينتهي خلال 3 أيام.', time: 'الاثنين', href: 'Offers.dc.html', unread: false }
    ];
    const list = all.filter(n => s.tab === 0 || n.c === s.tab);
    let last = '';
    const items = list.map(n => {
      const head = n.g !== last; last = n.g;
      const unread = n.unread && !s.read;
      const o = Object.assign({}, n, { head, headLabel: n.g, unread,
        card: 'border-radius: 18px; padding: 12px; display: flex; align-items: flex-start; gap: 12px; text-decoration: none; flex-shrink: 0; background: ' + (unread ? '#FFFFFF; box-shadow: 0 4px 14px rgba(11,66,53,0.07)' : 'rgba(255,255,255,0.55)'),
        iconBox: 'width: 42px; height: 42px; border-radius: 13px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; ' + (n.warn ? 'background: #FFF4D6; color: #9A6B00' : n.k === 'offer' ? 'background: #F9C443; color: #0B4235' : 'background: #E3EFE8; color: #0D766F') });
      ['flight', 'visa', 'esim', 'offer', 'pay'].forEach(k => { o['is_' + k] = n.k === k; });
      return o;
    });
    const labels = ['الكل', 'الحجوزات', 'العروض', 'المدفوعات'];
    return { items, readAll: () => this.setState({ read: true }),
      tabs: labels.map((l, i) => ({ label: l, on: i === s.tab ? 'true' : 'false', pick: () => this.setState({ tab: i }),
        style: 'height: 38px; padding: 0 14px; border-radius: 19px; font-family: inherit; font-size: 13px; cursor: pointer; ' + (i === s.tab ? 'border: 0; background: #0B4235; color: #FFFFFF; font-weight: 700' : 'border: 1.5px solid #D8E2D9; background: #FFFFFF; color: #0B4235; font-weight: 600') })) };
  }
}
