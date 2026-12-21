import { selectHelper } from "utils/functions";
import * as yup from "yup";

export const MAX_MESSAGE_ATTACHMENTS = 5;
export const MAX_MESSAGE_ATTACHMENT_SIZE = 10 * 1024 * 1024;

export const messageSchema = yup.object({
  objet: yup.string().required().nullable(),
  contenu: yup.string().required().nullable(),
  attachments: yup
    .array()
    .of(yup.mixed<File>().required())
    .max(MAX_MESSAGE_ATTACHMENTS, `Vous pouvez joindre au maximum ${MAX_MESSAGE_ATTACHMENTS} fichiers.`)
    .test("max-file-size", "Chaque pièce jointe doit faire 10 Mo maximum.", (files) =>
      (files ?? []).every((file) => file.size <= MAX_MESSAGE_ATTACHMENT_SIZE)
    ),
});

const toBody = (data: Record<string, any>) => {
  const critere: Record<string, any> = {
    value: {},
  };
  critere.mode = data.critere.mode;
  switch (critere.mode) {
    case "profil":
      critere.value = {
        fonction_id: selectHelper.getValue(data.critere.value.fonction),
        organisation_id: selectHelper.getValue(data.critere.value.organisation),
        nature_id: selectHelper.getValue(data.critere.value.nature),
      };
      break;
    case "personne":
      critere.value = {
        type: selectHelper.getValue(data.critere.value.type),
      };
      break;
    default:
      break;
  }
  return {
    objet: data.objet,
    contenu: data.contenu,
    critere: {
      ...critere,
      value: Object.entries(critere.value)
        .filter((e) => !!e[1])
        .reduce((prev, curr) => {
          prev[curr[0]] = curr[1];
          return prev;
        }, {} as any),
    },
  };
};

const toFormData = (data: Record<string, any>) => {
  const body = toBody(data);
  const formData = new FormData();

  formData.append("objet", body.objet);
  formData.append("contenu", body.contenu);
  formData.append("critere", JSON.stringify(body.critere));

  (data.attachments ?? []).forEach((file: File) => {
    formData.append("attachments[]", file);
  });

  return formData;
};

export const messageConverter = {
  toBody,
  toFormData,
};
