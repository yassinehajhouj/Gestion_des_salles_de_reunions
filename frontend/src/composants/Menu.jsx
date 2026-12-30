import { Link, NavLink } from "react-router-dom";
import { useSession } from "../session.jsx";

export default function Menu() {
  const { utilisateur, deconnecter } = useSession();
  return (
    <header className="menu">
      <Link to="/salles" className="marque">
        Gestion des salles de réunion — ONCF
      </Link>
      <nav>
        <NavLink to="/salles">Salles</NavLink>
        <NavLink to="/reunions">Réunions</NavLink>
        <NavLink to="/utilisateurs">Utilisateurs</NavLink>
      </nav>
      <div className="menu-compte">
        <NavLink to="/mon-compte" className="menu-login" title="Mon compte">
          {utilisateur.login}
        </NavLink>
        <button type="button" onClick={deconnecter}>
          Déconnexion
        </button>
      </div>
    </header>
  );
}
