
class Component extends DCLogic {
  renderVals() { return {}; }
  componentDidMount() { this._t = setTimeout(function(){ var c=document.querySelector('#tw-stage .tw-screen:last-child'); if(c && c.getAttribute('data-screen')==='Main.dc.html' && window.twGo) window.twGo('Onboarding1.dc.html'); }, 3600); }
  componentWillUnmount() { clearTimeout(this._t); }
}
