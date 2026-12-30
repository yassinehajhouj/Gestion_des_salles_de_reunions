const CLE = "jeton";

export const jeton = {
  lire: () => localStorage.getItem(CLE),
  ecrire: (valeur) => localStorage.setItem(CLE, valeur),
  effacer: () => localStorage.removeItem(CLE),
};

/** Rassemble les messages d'erreur renvoyés par Django REST Framework. */
function extraireMessages(erreur) {
  if (typeof erreur === "string") return [erreur];
  if (erreur && typeof erreur === "object") return Object.values(erreur).flatMap(extraireMessages);
  return [];
}

export class ErreurApi extends Error {
  constructor(statut, donnees) {
    super(extraireMessages(donnees).join(" ") || "Une erreur est survenue. Veuillez réessayer.");
    this.statut = statut;
  }
}

async function requete(methode, chemin, corps) {
  const entetes = {};
  const cle = jeton.lire();
  if (cle) entetes.Authorization = `Token ${cle}`;
  if (corps && !(corps instanceof FormData)) {
    entetes["Content-Type"] = "application/json";
    corps = JSON.stringify(corps);
  }

  let reponse;
  try {
    reponse = await fetch(`/api/${chemin}`, { method: methode, headers: entetes, body: corps });
  } catch {
    throw new ErreurApi(0, "Le serveur est injoignable.");
  }
  const donnees = await reponse.json().catch(() => null);
  if (!reponse.ok) {
    if (reponse.status === 401) window.dispatchEvent(new Event("session-expiree"));
    throw new ErreurApi(reponse.status, donnees);
  }
  return donnees;
}

export const api = {
  get: (chemin, parametres) =>
    requete("GET", parametres ? `${chemin}?${new URLSearchParams(parametres)}` : chemin),
  post: (chemin, corps) => requete("POST", chemin, corps),
  put: (chemin, corps) => requete("PUT", chemin, corps),
  patch: (chemin, corps) => requete("PATCH", chemin, corps),
  supprimer: (chemin) => requete("DELETE", chemin),
};
