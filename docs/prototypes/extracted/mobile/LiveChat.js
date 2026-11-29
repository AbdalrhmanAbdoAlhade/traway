
class Component extends DCLogic {
  constructor(props) {
    super(props);
    this.state = { draft: '', typing: false, msgs: [
      { me: false, text: 'أهلاً يا مريم! أنا سارة من Traway. أقدر أساعدك في إيه؟', time: '1:05 م' },
      { me: true, text: 'عايزة أضيف حقيبة لرحلة دبي', time: '1:06 م' },
      { me: true, card: true, time: '1:06 م' },
      { me: false, text: 'تمام، الحقيبة الإضافية 23 كجم بـ 950 ج.م للمسافر في الاتجاه الواحد. تحبي أضيفها لكام مسافر؟', time: '1:07 م' }
    ] };
  }
  push(text) {
    if (!text) return;
    const msgs = this.state.msgs.concat([{ me: true, text, time: 'دلوقتي' }]);
    this.setState({ msgs: msgs, draft: '', typing: true });
    clearTimeout(this._t);
    this._t = setTimeout(() => {
      this.setState({ typing: false, msgs: this.state.msgs.concat([{ me: false, text: 'تم! ضفت الطلب على حجزك وهيوصلك رابط الدفع خلال دقيقة.', time: 'دلوقتي' }]) });
    }, 1400);
  }
  componentWillUnmount() { clearTimeout(this._t); }
  renderVals() {
    const msgs = this.state.msgs.slice(-5).map(m => ({
      isCard: !!m.card, isText: !m.card, text: m.text || '', time: m.time,
      wrap: 'display: flex; flex-direction: column; gap: 2px; max-width: 80%; align-self: ' + (m.me ? 'flex-end' : 'flex-start') + '; align-items: ' + (m.me ? 'flex-end' : 'flex-start'),
      bubble: 'font-size: 13px; line-height: 1.7; padding: 10px 14px; ' + (m.me ? 'background: #0B4235; color: #FFFFFF; border-radius: 18px 18px 6px 18px' : 'background: #FFFFFF; color: #0B4235; border-radius: 18px 18px 18px 6px')
    }));
    return { msgs, typing: this.state.typing, draft: this.state.draft,
      onDraft: (e) => this.setState({ draft: e.target.value }),
      sendDraft: () => this.push((this.state.draft || '').trim()),
      quick: ['لمسافرين اتنين', 'لكل المسافرين', 'كلّمني تليفون'].map(l => ({ label: l, send: () => this.push(l) })) };
  }
}
