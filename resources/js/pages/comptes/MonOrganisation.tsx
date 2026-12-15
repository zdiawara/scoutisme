import { useAuth } from "hooks";
import { Organisation } from "pages/organisations/view";
import { Card } from "react-bootstrap";
const MonOrganisation = () => {
  const { user } = useAuth();
  const organisation = user?.personne?.organisation;

  if (organisation) {
    return <Organisation organisationId={organisation.id} />;
  }
  return (
    <Card className="mt-3" body>
      Pas de structure/organe à afficher
    </Card>
  );
};

export default MonOrganisation;
