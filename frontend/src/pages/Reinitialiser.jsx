import { useNavigate, useParams } from "react-router-dom";
import { api } from "../api.js";
import { Alerte } from "../composants/Alerte.jsx";
import CartePublique from "../composants/CartePublique.jsx";
import ChampMotDePasse from "../composants/ChampMotDePasse.jsx";
import { useEnvoi } from "../hooks.js";

export default function Reinitialiser() {
  const { uid, jeton } = useParams();
  const naviguer = useNavigate();
  const { envoyer, envoi, erreur } = useEnvoi(async (donnees) => {
    await api.post("auth/reinitialiser/", {
      uid,
      jeton,
      mot_de_passe: donnees.get("mot_de_passe"),
    });
    naviguer("/connexion", { state: { message: "Votre mot de passe a été réinitialisé." } });
  });

  return (
    <CartePublique titre="Nouveau mot de passe">
      <Alerte>{erreur}</Alerte>
      <form onSubmit={envoyer}>
        <ChampMotDePasse
          libelle="Nouveau mot de passe (4 caractères minimum)"
          name="mot_de_passe"
          minLength={4}
          autoComplete="new-password"
        />
        <button className="btn btn-orange btn-large" disabled={envoi}>
          Réinitialiser
        </button>
      </form>
    </CartePublique>
  );
}
