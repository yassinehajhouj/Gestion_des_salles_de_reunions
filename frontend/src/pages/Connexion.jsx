import { Link } from "react-router-dom";
import { Alerte, MessageNavigation } from "../composants/Alerte.jsx";
import CartePublique from "../composants/CartePublique.jsx";
import ChampMotDePasse from "../composants/ChampMotDePasse.jsx";
import { useEnvoi } from "../hooks.js";
import { useSession } from "../session.jsx";

export default function Connexion() {
  const { connecter } = useSession();
  const { envoyer, envoi, erreur } = useEnvoi((donnees) =>
    connecter(donnees.get("login"), donnees.get("mot_de_passe")),
  );

  return (
    <CartePublique titre="Accédez à votre espace de gestion des salles de réunion">
      <MessageNavigation />
      <Alerte>{erreur}</Alerte>
      <form onSubmit={envoyer}>
        <div className="champ">
          <label htmlFor="login">Login</label>
          <input id="login" name="login" autoComplete="username" required autoFocus />
        </div>
        <ChampMotDePasse
          libelle="Mot de passe"
          name="mot_de_passe"
          autoComplete="current-password"
        />
        <button className="btn btn-orange btn-large" disabled={envoi}>
          Se connecter
        </button>
      </form>
      <p className="liens">
        <Link to="/mot-de-passe-oublie">Mot de passe oublié ?</Link>
        <Link to="/inscription">Créer un compte</Link>
      </p>
    </CartePublique>
  );
}
