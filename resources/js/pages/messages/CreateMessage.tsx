import { FC } from "react";
import { MessageForm } from "./form";
import { messageApi } from "api";
import { messageConverter } from "./form/messageUtils";
import { notifier } from "utils/notification";

const CreateMessage: FC = () => {
  const create = async (input: Parameters<typeof messageConverter.toBody>[0]) => {
    const message = await messageApi.createWithAttachments<{
      delivery_summary: { total: number; queued: number; sent: number; failed: number };
    }>(messageConverter.toFormData(input));
    const delivery = message?.delivery_summary;

    if (!delivery) {
      notifier.erreur("Le bilan de l’envoi n’a pas été renvoyé.");
      return message;
    }

    const summary = `${delivery.queued} en file, ${delivery.sent} envoyé(s), ${delivery.failed} échec(s).`;
    if (delivery.failed > 0) {
      notifier.erreur(summary);
    } else {
      notifier.succes(summary);
    }

    return message;
  };

  return (
    <MessageForm
      onSave={create}
      title="Envoyer un mail"
      withNotification={false}
      defaultValues={{
        critere: {
          mode: "all",
        },
      }}
    />
  );
};

export default CreateMessage;
