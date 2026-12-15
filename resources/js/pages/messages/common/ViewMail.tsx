import { View } from "components";
import { Alert, Card } from "react-bootstrap";
import { MessageResource } from "types/message.type";

type ViewMailProps = {
  message: MessageResource;
};

export const ViewMail = ({ message }: ViewMailProps) => {
  return (
    <Card className="shadow-sm">
      {message.delivery_summary && (
        <Alert className="m-3 mb-0" variant={message.delivery_summary.failed > 0 ? "warning" : "info"}>
          Suivi de l’envoi : {message.delivery_summary.queued} en attente, {message.delivery_summary.sent} envoyé(s),{" "}
          {message.delivery_summary.failed} échec(s) sur {message.delivery_summary.total}.
        </Alert>
      )}
      <View.Header label="Objet" />
      <Card.Body>
        <View.Item>{message?.objet}</View.Item>
      </Card.Body>
      <View.Header label="Corps du mail" />
      <Card.Body>
        <div className="text-dark" dangerouslySetInnerHTML={{ __html: message?.contenu || "" }} />
      </Card.Body>
    </Card>
  );
};
