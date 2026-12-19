(() => {
  "use strict";
  const input = document.getElementById("wpSrPreviewInput");
  const slugOut = document.getElementById("wpSrPreviewSlug");
  const latOut = document.getElementById("wpSrPreviewLat");
  const cirOut = document.getElementById("wpSrPreviewCir");
  const djToggle = document.querySelector('input[name="wp_sr_translit_settings[dj_as_dj]"]');

  if (!input || !slugOut || !latOut || !cirOut) return;

  const cyrToLat = {
    А:"A",Б:"B",В:"V",Г:"G",Д:"D",Ђ:"Đ",Е:"E",Ж:"Ž",З:"Z",И:"I",Ј:"J",К:"K",Л:"L",Љ:"Lj",М:"M",Н:"N",Њ:"Nj",О:"O",П:"P",Р:"R",С:"S",Т:"T",Ћ:"Ć",У:"U",Ф:"F",Х:"H",Ц:"C",Ч:"Č",Џ:"Dž",Ш:"Š",
    а:"a",б:"b",в:"v",г:"g",д:"d",ђ:"đ",е:"e",ж:"ž",з:"z",и:"i",ј:"j",к:"k",л:"l",љ:"lj",м:"m",н:"n",њ:"nj",о:"o",п:"p",р:"r",с:"s",т:"t",ћ:"ć",у:"u",ф:"f",х:"h",ц:"c",ч:"č",џ:"dž",ш:"š"
  };

  const latToCyr = [
    ["DŽ","Џ"],["Dž","Џ"],["dž","џ"],["LJ","Љ"],["Lj","Љ"],["lj","љ"],["NJ","Њ"],["Nj","Њ"],["nj","њ"],
    ["Đ","Ђ"],["đ","ђ"],["Ž","Ж"],["ž","ж"],["Č","Ч"],["č","č"],["Ć","Ћ"],["ć","ћ"],["Š","Ш"],["š","š"],
    ["A","А"],["B","Б"],["V","В"],["G","Г"],["D","Д"],["E","Е"],["Z","З"],["I","И"],["J","Ј"],["K","К"],["L","Л"],["M","М"],["N","Н"],["O","О"],["P","П"],["R","Р"],["S","С"],["T","Т"],["U","У"],["F","Ф"],["H","Х"],["C","Ц"],
    ["a","а"],["b","б"],["v","в"],["g","г"],["d","д"],["e","е"],["z","з"],["i","и"],["j","ј"],["k","к"],["l","л"],["m","м"],["n","н"],["o","о"],["p","п"],["r","р"],["s","с"],["t","т"],["u","у"],["f","ф"],["h","х"],["c","ц"]
  ];
  latToCyr[7] = ["č", "ч"];

  function toLat(s) {
    return s.replace(/./g, (ch) => cyrToLat[ch] || ch);
  }

  function toCir(s) {
    let out = s;
    for (const [k, v] of latToCyr) out = out.split(k).join(v);
    return out;
  }

  function toSlug(s, dj) {
    const lat = toLat(s).replace(/[Đđ]/g, dj ? "dj" : "d").replace(/[Žž]/g, "z").replace(/[ČčĆć]/g, "c").replace(/[Šš]/g, "s");
    return "/" + lat.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "");
  }

  function update() {
    const val = input.value || "";
    const dj = djToggle ? djToggle.checked : true;
    slugOut.textContent = toSlug(val, dj) || "/";
    latOut.textContent = toLat(val) || "—";
    cirOut.textContent = toCir(val) || "—";
  }

  input.addEventListener("input", update);
  if (djToggle) djToggle.addEventListener("change", update);
  update();
})();
