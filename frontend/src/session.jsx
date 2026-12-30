import { createContext, useContext, useEffect, useState } from "react";
import { api, jeton } from "./api.js";

const Session = createContext(null);
export const useSession = () => useContext(Session);

export function FournisseurSession({ children }) {
  const [utilisateur, setUtilisateur] = useState(null);
  const [chargement, setChargement] = useState(Boolean(jeton.lire()));

  function oublier() {
    jeton.effacer();
    setUtilisateur(null);
  }

  useEffect(() => {
    window.addEventListener("session-expiree", oublier);
    if (jeton.lire()) {
      api
        .get("auth/moi/")
        .then(setUtilisateur)
        .catch(() => {})
        .finally(() => setChargement(false));
    }
    return () => window.removeEventListener("session-expiree", oublier);
  }, []);

  async function connecter(login, motDePasse) {
    const reponse = await api.post("auth/connexion/", { login, mot_de_passe: motDePasse });
    jeton.ecrire(reponse.jeton);
    setUtilisateur(reponse.utilisateur);
  }

  async function deconnecter() {
    await api.post("auth/deconnexion/").catch(() => {});
    oublier();
  }

  if (chargement) return <p className="chargement">Chargement…</p>;
  return (
    <Session.Provider
      value={{
        utilisateur,
        estAdmin: utilisateur?.role === "ADMIN",
        setUtilisateur,
        connecter,
        deconnecter,
      }}
    >
      {children}
    </Session.Provider>
  );
}
